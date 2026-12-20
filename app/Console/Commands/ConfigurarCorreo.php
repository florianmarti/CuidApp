<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * Deja CuidApp mandando correos reales por el SMTP de Hostinger (gratis con
 * el plan), por ejemplo desde noreply@mostrodev.com.
 *
 * La contraseña del buzón nunca se muestra ni se pasa en la línea de comandos:
 * se lee de la entrada estándar (bash `read -s`), igual que cuidapp:crear-admin.
 *
 *   read -rsp "Contraseña del buzón: " C; echo; printf '%s\n' "$C" | \
 *     php artisan cuidapp:configurar-correo noreply@mostrodev.com --clave-stdin --probar=tu@correo.com; unset C
 */
class ConfigurarCorreo extends Command
{
    protected $signature = 'cuidapp:configurar-correo
        {buzon : Buzón que envía, por ejemplo noreply@mostrodev.com}
        {--clave-stdin : Leer la contraseña del buzón de la entrada estándar (una línea)}
        {--host=smtp.hostinger.com : Servidor SMTP}
        {--puerto=465 : Puerto SMTP (465 con SSL)}
        {--nombre=CuidApp : Nombre que ven en el remitente}
        {--probar= : Correo al que mandar una prueba al terminar}';

    protected $description = 'Configura el envío de correos reales por SMTP en el .env (contraseña oculta)';

    /** De dónde se lee la contraseña y qué .env se escribe. Los tests los cambian. */
    public static string $entrada = 'php://stdin';

    public static ?string $archivoEnv = null;

    public function handle(): int
    {
        $buzon = mb_strtolower(trim($this->argument('buzon')));
        if (Validator::make(['b' => $buzon], ['b' => 'required|email'])->fails()) {
            $this->error('Ese buzón no es un correo válido.');

            return self::FAILURE;
        }

        if (! $this->option('clave-stdin')) {
            $this->error('La contraseña no se pide en pantalla. Pásala oculta así:');
            $this->line('  read -rsp "Contraseña del buzón: " C; echo; printf \'%s\n\' "$C" | php artisan cuidapp:configurar-correo '.$buzon.' --clave-stdin; unset C');

            return self::FAILURE;
        }

        $clave = rtrim((string) fgets(fopen(self::$entrada, 'r')), "\r\n");
        if ($clave === '') {
            $this->error('No llegó ninguna contraseña. No se cambió nada.');

            return self::FAILURE;
        }

        $archivo = self::$archivoEnv ?? base_path('.env');
        if (! is_file($archivo) || ! is_writable($archivo)) {
            $this->error('No encuentro el archivo .env o no se puede escribir.');

            return self::FAILURE;
        }

        $valores = [
            'MAIL_MAILER' => 'smtp',
            'MAIL_SCHEME' => (int) $this->option('puerto') === 465 ? 'smtps' : 'smtp',
            'MAIL_HOST' => $this->option('host'),
            'MAIL_PORT' => (string) (int) $this->option('puerto'),
            'MAIL_USERNAME' => $buzon,
            'MAIL_PASSWORD' => $clave,
            'MAIL_FROM_ADDRESS' => $buzon,
            'MAIL_FROM_NAME' => $this->option('nombre'),
        ];

        $contenido = (string) file_get_contents($archivo);
        foreach ($valores as $clavEnv => $valor) {
            $linea = $clavEnv.'='.self::citar($valor);
            $patron = '/^'.preg_quote($clavEnv, '/').'=.*$/m';
            $contenido = preg_match($patron, $contenido)
                ? preg_replace_callback($patron, fn () => $linea, $contenido, 1)
                : rtrim($contenido, "\n")."\n".$linea."\n";
        }
        file_put_contents($archivo, $contenido);

        $this->info("Listo: CuidApp manda los correos desde {$buzon} por {$valores['MAIL_HOST']}:{$valores['MAIL_PORT']}.");
        $this->line('Corre "php artisan optimize" para que tome la configuración nueva.');

        if ($destino = $this->option('probar')) {
            return $this->probar($destino, $valores);
        }

        return self::SUCCESS;
    }

    /** Manda una prueba con los valores recién escritos (el .env ya se leyó al arrancar). */
    private function probar(string $destino, array $v): int
    {
        try {
            config()->set('mail.default', 'smtp');
            config()->set('mail.from', ['address' => $v['MAIL_FROM_ADDRESS'], 'name' => $v['MAIL_FROM_NAME']]);
            config()->set('mail.mailers.smtp', array_merge(config('mail.mailers.smtp'), [
                'scheme' => $v['MAIL_SCHEME'],
                'host' => $v['MAIL_HOST'],
                'port' => (int) $v['MAIL_PORT'],
                'username' => $v['MAIL_USERNAME'],
                'password' => $v['MAIL_PASSWORD'],
            ]));
            app('mail.manager')->forgetMailers();
            Mail::raw('Prueba de CuidApp: si lees esto, los correos ya salen.', fn ($m) => $m->to($destino)->subject('Prueba de correo de CuidApp'));
            $this->info("Correo de prueba enviado a {$destino}.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('No se pudo enviar la prueba: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /** Pone el valor entre comillas para el .env sin que se interprete. */
    public static function citar(string $valor): string
    {
        if (! str_contains($valor, "'")) {
            return "'".$valor."'";
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $valor).'"';
    }
}
