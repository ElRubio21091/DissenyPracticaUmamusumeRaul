<?php /* Autor: Raul Rubio - Pt04 | Cabecera HTML común (Tailwind por CDN) */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Umamusume: Pretty Derby') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=M+PLUS+Rounded+1c:wght@400;700&display=swap" rel="stylesheet">

    <!-- Tailwind por CDN (necesita internet) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { brand: { blue: '#4543FF', pink: '#B8349F', paper: '#F3F0F0' } },
                    fontFamily: { sans: ['"M PLUS Rounded 1c"', 'ui-sans-serif', 'system-ui', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        /* Foco de teclado bien visible en toda la web.
           Doble anillo: blanco pegado al elemento (box-shadow) y negro por fuera (outline).
           Así destaca sobre cualquier fondo: el azul de la cabecera, el lila de los botones o el fondo claro.
           :focus-visible solo aparece al navegar con teclado, no al hacer clic con el ratón.
           Los campos de texto que usan "focus:outline-none" + anillo lila siguen con su anillo. */
        :focus-visible { outline: 3px solid #000; outline-offset: 3px; box-shadow: 0 0 0 3px #fff; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-brand-paper font-sans text-black">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:font-bold">
    Skip to main content
</a>
<?php include __DIR__ . '/flash.php'; ?>
