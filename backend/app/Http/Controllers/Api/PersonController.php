<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Services\AuditLogger;
use App\Support\IdentityRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Person::query()->with('user:id,person_id,username,email,locked_at');
        if ($request->boolean('without_account')) {
            $query->whereDoesntHave('user', fn ($user) => $user->withTrashed());
        }
        if ($term = trim($request->string('q')->toString())) {
            $query->where(fn ($builder) => $builder
                ->where('first_name', 'like', "%{$term}%")
                ->orWhere('first_surname', 'like', "%{$term}%")
                ->orWhere('identification', 'like', "%{$term}%"));
        }

        $sort = $request->validate(['sort' => ['sometimes', 'in:first_name,first_surname,identification,birth_date,created_at'], 'direction' => ['sometimes', 'in:asc,desc']]);

        return response()->json($query->orderBy($sort['sort'] ?? 'first_surname', $sort['direction'] ?? 'asc')->orderBy('id')->paginate(min(100, max(10, $request->integer('per_page', 20)))));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);
        $person = DB::transaction(function () use ($data, $request): Person {
            $created = Person::query()->create($data);
            app(AuditLogger::class)->record($request, $request->user(), null, 'people.created', 'success', ['person_id' => $created->id]);

            return $created;
        });

        return response()->json(['data' => $person], 201);
    }

    public function show(Person $person): JsonResponse
    {
        return response()->json(['data' => $person->load('user:id,person_id,username,email,locked_at')]);
    }

    public function update(Request $request, Person $person): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Usa Mi cuenta para editar tus datos permitidos.');
        $data = $this->validatedData($request, $person);
        DB::transaction(function () use ($person, $data, $request): void {
            $user = $person->user()->lockForUpdate()->first();
            abort_if($user?->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
            $lockedPerson = Person::query()->lockForUpdate()->findOrFail($person->id);
            $lockedPerson->update($data);
            $user?->update(['name' => $lockedPerson->full_name]);
            app(AuditLogger::class)->record($request, $request->user(), $user, 'people.updated', 'success', ['person_id' => $person->id]);
        });

        return response()->json(['data' => $person->fresh()]);
    }

    public function destroy(Request $request, Person $person): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Solo un administrador puede eliminar personas.');
        DB::transaction(function () use ($person, $request): void {
            $lockedPerson = Person::query()->lockForUpdate()->findOrFail($person->id);
            abort_if($lockedPerson->user()->withTrashed()->exists(), 409, 'La persona tiene una cuenta asociada.');
            $lockedPerson->delete();
            app(AuditLogger::class)->record($request, $request->user(), null, 'people.deleted', 'success', ['person_id' => $person->id]);
        });

        return response()->json(['message' => 'Persona eliminada.']);
    }

    private function validatedData(Request $request, ?Person $person = null): array
    {
        return $request->validate(IdentityRules::person($person?->id));
    }
}
