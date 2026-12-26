<?php $e = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="es" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?></title>
    <link href='https://fonts.googleapis.com/css?family=Capriola' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="./assets/base.css">
</head>

<body class="flex flex-col h-full">
    <?php require_once "oj-header.php" ?>
    <main class="container mx-auto p-4 grid grid-cols-0">

        <div class="isolate bg-white px-6 sm:py-20 lg:px-8">
            <?php if ($done !== null) { ?>
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Listo</h2>
                    <p class="mt-6 text-gray-700">Tu nombre de usuario ahora es <b><?php echo $e($done) ?></b>. Desde hoy inicia sesión con ese nombre; tu contraseña es la misma.</p>
                    <a href="index.php" class="mt-10 inline-block rounded-md bg-indigo-600 px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Continuar</a>
                </div>
            <?php } else { ?>
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Elige un nuevo nombre de usuario</h2>
                </div>
                <div class="mx-auto mt-10 max-w-xl text-gray-700 space-y-3">
                    <p>Tu nombre de usuario <b><?php echo $e($pending['old_user_id']) ?></b> no es apropiado para una plataforma que usan estudiantes de todas las edades.</p>
                    <?php if (!empty($pending['reason'])) { ?>
                        <p>Motivo: <?php echo $e($pending['reason']) ?></p>
                    <?php } ?>
                    <p>Tu cuenta y tus envíos siguen intactos. Mientras tanto tu nombre aparece como "Usuario oculto" y no puedes enviar soluciones.</p>
                </div>
                <form method="POST" class="mx-auto mt-8 max-w-xl">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="new_user_id">Nuevo nombre de usuario</label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500" id="new_user_id" name="new_user_id" value="<?php echo $e($value) ?>" required minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autofocus>
                        <p class="mt-1 text-sm text-gray-500">De 3 a 20 caracteres: letras, números o guion bajo.</p>
                    </div>
                    <?php if ($error !== '') { ?>
                        <p class="text-red-500 italic"><?php echo $e($error) ?></p>
                    <?php } ?>
                    <div class="mt-10">
                        <button type="submit" class="block w-full rounded-md bg-indigo-600 px-3.5 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Guardar</button>
                    </div>
                    <p class="mt-6 text-center text-sm"><a href="logout.php" class="text-indigo-600 hover:underline">Cerrar sesión</a></p>
                </form>
            <?php } ?>
        </div>

    </main>

    <?php require_once "oj-footer.php" ?>

</body>

</html>
