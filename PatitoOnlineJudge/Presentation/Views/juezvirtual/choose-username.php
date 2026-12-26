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

        <div class="isolate bg-white px-6 py-24 sm:py-32 lg:px-8">
            <?php if ($done !== null) { ?>
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Nombre de usuario cambiado</h2>
                    <p class="mt-6 text-gray-900">Ahora eres <b><?php echo $e($done) ?></b>. Inicia sesión con ese nombre y tu misma contraseña.</p>
                </div>
                <div class="mt-10 flex flex-col items-center">
                    <a href="index.php" class="mt-4 text-sm text-indigo-600 hover:underline">Ir al inicio</a>
                </div>
            <?php } else { ?>
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Cambio de Usuario</h2>
                    <p class="mt-6 text-gray-900">El usuario <b><?php echo $e($pending['old_user_id']) ?></b> no está permitido<?php echo empty($pending['reason']) ? '' : ' (' . $e($pending['reason']) . ')' ?>. Elige otro para seguir usando el juez; tus envíos se mantienen.</p>
                </div>
                <form method="POST" class="mx-auto mt-16 max-w-xl sm:mt-20">
                    <div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="new_user_id" class="block text-sm font-semibold leading-6 text-gray-900">Nuevo usuario</label>
                            <div class="mt-2.5">
                                <input type="text" name="new_user_id" id="new_user_id" value="<?php echo $e($value) ?>" required minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" title="De 3 a 20 letras, números o _" autofocus class="block w-full rounded-md border-0 px-3.5 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            </div>
                        </div>
                    </div>
                    <?php if ($error !== '') { ?>
                        <p class="text-red-500 text-xl italic"><?php echo $e($error) ?></p>
                    <?php } ?>
                    <div class="mt-10">
                        <button type="submit" class="block w-full rounded-md bg-indigo-600 px-3.5 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Guardar</button>
                    </div>
                </form>
                <div class="mt-10 flex flex-col items-center">
                    <a href="logout.php" class="mt-4 text-sm text-indigo-600 hover:underline">Cerrar sesión</a>
                </div>
            <?php } ?>
        </div>

    </main>

    <?php require_once "oj-footer.php" ?>

</body>

</html>
