<x-guest-layout ancho="sm:max-w-3xl" titulo="Aviso de Privacidad · CuidApp">
    <article class="cu-legal">
        <h1>Aviso de Privacidad</h1>
        <p class="cu-legal-fecha">Última actualización: {{ $legal['actualizado'] }}</p>

        <h2>Quién es responsable de tus datos</h2>
        <p>{{ $legal['responsable'] }}, con domicilio en {{ $legal['domicilio'] }}, es responsable del tratamiento de los datos personales que se recaban en CuidApp (cuidapp.mostrodev.com).</p>

        <h2>Qué datos recabamos</h2>
        <ul>
            <li><strong>Al registrarte:</strong> nombre, correo, teléfono y dirección.</li>
            <li><strong>Si eres guardia:</strong> foto de perfil, identificación oficial (INE, licencia o pasaporte), sobrenombre y un contacto de emergencia.</li>
            <li><strong>Durante el turno:</strong> la ubicación del celular del guardia en el momento en que marca un punto, entra, entrega o recibe un turno, y las fotos que toma en ese momento.</li>
            <li><strong>Al solicitar una demo:</strong> nombre, empresa, teléfono, correo y el mensaje que escribas.</li>
        </ul>
        <p>CuidApp no lee la ubicación del guardia fuera de esos momentos.</p>

        <h2>Para qué los usamos</h2>
        <ul>
            <li>Crear y administrar tu cuenta, y confirmar tu correo.</li>
            <li>Registrar rondines, turnos, relevos e incidentes, y armar el reporte que recibe el dueño del predio.</li>
            <li>Verificar la identidad de los guardias antes de asignarles un predio.</li>
            <li>Avisarte de lo que pasa en tus turnos y predios.</li>
            <li>Responder a tu solicitud de demo o de soporte.</li>
        </ul>

        <h2>Con quién se comparten</h2>
        <p>Los rondines, fotos e incidentes de un predio los ven el administrador del servicio y el dueño de ese predio, y cualquier persona a quien el dueño le comparta el enlace de su reporte. No vendemos tus datos ni los usamos para publicidad.</p>
        <p>Los datos se guardan en el servidor contratado para operar CuidApp, y los correos se envían con su servicio de correo.</p>

        <h2>Tus derechos</h2>
        <p>Puedes pedir el acceso, la corrección o el borrado de tus datos, oponerte a su uso o retirar tu consentimiento. Escribe a <a href="mailto:{{ $legal['correo'] }}">{{ $legal['correo'] }}</a> con tu nombre, el correo de tu cuenta y lo que pides. Te responderemos en un máximo de 20 días hábiles.</p>

        <h2>Cambios a este aviso</h2>
        <p>Si este aviso cambia, publicaremos la nueva versión en esta misma página con su fecha.</p>
    </article>
</x-guest-layout>
