<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use App\Models\User;
use App\Models\RolesModel;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CrearUsuario;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GestionAcademicaController;
use App\Http\Controllers\MateriaController;
use App\Http\Controllers\DocenteCursoController;
use App\Http\Controllers\InstitucionController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\GestionFinancieraController;
use App\Http\Controllers\GestionDisciplinariaController;

// Ruta raíz redirige al login
Route::get('/', fn () => redirect('/login'));

// Rutas de autenticación
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rutas de registro
Route::get('/registro', [CrearUsuario::class, 'showRegistrationForm'])->name('register');
Route::post('/registro', [CrearUsuario::class, 'register']);

// Rutas protegidas
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // Perfil (con relaciones cargadas)
    Route::get('/perfil', function () {
        $user = User::findOrFail(Auth::id())->load(['role', 'acudientes', 'acudiente']);
        return view('profile', ['user' => $user]);
    })->name('perfil');

    Route::get('/perfil/editar', function () {
        $user = User::findOrFail(Auth::id())->load(['role', 'acudientes', 'acudiente']);
        return view('profile_edit', ['user' => $user]);
    })->name('perfil.editar');

    Route::put('/perfil', function (Request $request) {
        $user = User::findOrFail(Auth::id());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password'])) {
            // Si tu modelo User tiene el cast 'password' => 'hashed', bastaría asignar plano:
            $user->password = $validated['password'];
            // Si no, usa: $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('perfil')->with('success', 'Perfil actualizado correctamente.');
    })->name('perfil.update');

    // Crear estudiante — solo para acudientes
    Route::get('/perfil/crear-estudiante', function () {
        $user = User::findOrFail(Auth::id());
        if (optional($user->role)->nombre !== 'Acudiente') {
            abort(403, 'Acceso no autorizado');
        }
        return view('profile_create_student');
    })->name('perfil.crear_estudiante');

    Route::post('/perfil/crear-estudiante', function (Request $request) {
        $user = User::findOrFail(Auth::id());
        if (optional($user->role)->nombre !== 'Acudiente') {
            abort(403, 'Acceso no autorizado');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $rolEstudiante = RolesModel::where('nombre', 'Estudiante')->first();
        $rolId = $rolEstudiante ? $rolEstudiante->id : null;

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'roles_id' => $rolId,
        ]);

        $newUser->acudiente_id = $user->id;
        $newUser->save();

        return redirect()->route('perfil')->with('success', 'Estudiante creado correctamente.');
    })->name('perfil.crear_estudiante.post');

    // Roles y usuarios
    Route::resource('roles', RolController::class);
    Route::get('roles-permisos', [RolController::class, 'permisosDisponibles'])->name('roles.permisos');
    Route::resource('usuarios', UserController::class)->except(['show']);

    // Gestión académica (páginas básicas)
    Route::get('gestion-academica', [GestionAcademicaController::class, 'index'])->name('gestion.index');
    Route::get('gestion-academica/crear-curso', [GestionAcademicaController::class, 'crearCurso'])->name('gestion.crearCurso');
    Route::get('gestion-academica/editar-curso', [GestionAcademicaController::class, 'editarCurso'])->name('gestion.editarCurso');
    Route::get('gestion-academica/horarios', [GestionAcademicaController::class, 'horarios'])->name('gestion.horarios');
    Route::post('gestion-academica/horarios', [GestionAcademicaController::class, 'guardarHorario'])->name('horarios.guardar');
    Route::get('gestion-academica/horarios/{id}/editar', [GestionAcademicaController::class, 'editarHorario'])->name('horarios.editar');
    Route::put('gestion-academica/horarios/{id}', [GestionAcademicaController::class, 'actualizarHorario'])->name('horarios.actualizar');
    Route::delete('gestion-academica/horarios/{id}', [GestionAcademicaController::class, 'eliminarHorario'])->name('horarios.eliminar');

    // Gestión institucional
    Route::get('/institucion', [InstitucionController::class, 'index'])->name('institucion.index');
    Route::post('/institucion', [InstitucionController::class, 'store'])->name('institucion.store');
    Route::put('/institucion/{id}', [InstitucionController::class, 'update'])->name('institucion.update');
    Route::view('/institucion/gestion', 'institucion')->name('institucion.gestion');

    // Cursos
    Route::get('gestion-academica/cursos', [GestionAcademicaController::class, 'panelCursos'])->name('cursos.panel');
    Route::post('gestion-academica/cursos', [GestionAcademicaController::class, 'guardarCurso'])->name('guardarCurso');
    Route::get('gestion-academica/cursos/{id}/editar', [GestionAcademicaController::class, 'editarCurso'])->name('editarCurso');
    Route::put('gestion-academica/cursos/{id}', [GestionAcademicaController::class, 'actualizarCurso'])->name('actualizarCurso');
    Route::delete('gestion-academica/cursos/{id}', [GestionAcademicaController::class, 'eliminarCurso'])->name('eliminarCurso');

    // Materias
    Route::get('gestion-academica/cursos/{id}/materias', [MateriaController::class, 'index'])->name('cursos.materias');
    Route::post('gestion-academica/cursos/{id}/materias', [MateriaController::class, 'store'])->name('materias.store');
    Route::get('gestion-academica/materias/{id}/editar', [MateriaController::class, 'edit'])->name('materias.editar');
    Route::put('gestion-academica/materias/{id}', [MateriaController::class, 'update'])->name('materias.actualizar');
    Route::post('gestion-academica/materias/crear', [MateriaController::class, 'storeFromModal'])->name('materias.crear');

    // Endpoints JSON de materias
    Route::get('gestion-academica/cursos/{id}/materias-json', [MateriaController::class, 'materiasJson'])->name('cursos.materias.json');
    Route::get('gestion-academica/materias/{id}/json', [MateriaController::class, 'materiaJson'])->name('materias.json');

    // Docentes ↔ Cursos
    Route::get('gestion-academica/docentes', [DocenteCursoController::class, 'index'])->name('docentes.index');
    Route::get('gestion-academica/docentes/{id}/cursos', [DocenteCursoController::class, 'edit'])->name('docentes.edit');
    Route::put('gestion-academica/docentes/{id}/cursos', [DocenteCursoController::class, 'update'])->name('docentes.update');
    Route::post('gestion-academica/docentes/asignar', [DocenteCursoController::class, 'assign'])->name('docentes.asignar');

    // Matrículas
    Route::resource('matriculas', MatriculaController::class);
    Route::get('matriculas/{matricula}/archivo/{campo}', [MatriculaController::class, 'archivo'])->name('matriculas.archivo');

    // Gestión Financiera
    Route::get('gestion-financiera', [GestionFinancieraController::class, 'index'])->name('financiera.index');
    Route::get('gestion-financiera/registrar-pago', [GestionFinancieraController::class, 'mostrarFormularioPago'])->name('financiera.formularioPago');
    Route::post('gestion-financiera/registrar-pago', [GestionFinancieraController::class, 'registrarPago'])->name('financiera.registrarPago');
    Route::get('gestion-financiera/estado-cuenta/{id}', [GestionFinancieraController::class, 'estadoCuenta'])->name('financiera.estadoCuenta');
    Route::get('gestion-financiera/reporte', [GestionFinancieraController::class, 'generarReporte'])->name('financiera.reporte');

    // Gestión Disciplinaria
    Route::resource('disciplinaria', GestionDisciplinariaController::class);
    Route::post('disciplinaria/{id}/asignar-sancion', [GestionDisciplinariaController::class, 'asignarSancion'])->name('disciplinaria.asignar_sancion');
    Route::get('disciplinaria/estadisticas', [GestionDisciplinariaController::class, 'estadisticas'])->name('disciplinaria.estadisticas');

}); // <-- cierre del middleware auth
// ...existing code...