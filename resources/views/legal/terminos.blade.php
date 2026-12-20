<x-guest-layout ancho="sm:max-w-3xl" titulo="Términos y Condiciones · CuidApp">
    <article class="cu-legal">
        <h1>Términos y Condiciones</h1>
        <p class="cu-legal-fecha">Última actualización: {{ $legal['actualizado'] }}</p>

        <h2>Qué es CuidApp</h2>
        <p>CuidApp es un sistema para registrar los rondines de guardias de seguridad: cada guardia marca los puntos de un predio desde su celular, con foto, hora del servidor y ubicación, y el dueño del predio recibe un reporte. Lo ofrece {{ $legal['responsable'] }}.</p>

        <h2>No es un servicio de emergencias</h2>
        <p>CuidApp no sustituye al 911 ni a ningún servicio de emergencia. Si alguien está en peligro, llama al 911.</p>

        <h2>Tu cuenta</h2>
        <ul>
            <li>Los datos que registres deben ser verdaderos y tuyos.</li>
            <li>Tu contraseña es personal. Avísanos si crees que alguien más la usa.</li>
            <li>Podemos suspender una cuenta que se use para engañar, por ejemplo con ubicaciones o fotos falsas.</li>
        </ul>

        <h2>Uso del celular del guardia</h2>
        <p>Para registrar un rondín, el guardia debe permitir el uso de la ubicación y de la cámara en su navegador. Si no lo permite, el rondín no se puede registrar.</p>

        <h2>Lo que el servicio garantiza y lo que no</h2>
        <p>CuidApp registra lo que el guardia marca y muestra en el reporte lo que quedó registrado. No garantiza que no ocurran robos, daños ni incidentes en el predio, y la precisión de la ubicación depende del GPS del celular. El servicio puede tener interrupciones por mantenimiento o fallas del servidor o de la conexión.</p>

        <h2>Precio</h2>
        <p>El precio y la forma de pago se acuerdan en el contrato de servicio de cada cliente.</p>

        <h2>Datos personales</h2>
        <p>El uso de tus datos se explica en el <a href="{{ route('legal.privacidad') }}">Aviso de Privacidad</a>.</p>

        <h2>Cambios y contacto</h2>
        <p>Si estos términos cambian, publicaremos la nueva versión en esta página con su fecha. Para cualquier duda, escribe a <a href="mailto:{{ $legal['correo'] }}">{{ $legal['correo'] }}</a>.</p>
    </article>
</x-guest-layout>
