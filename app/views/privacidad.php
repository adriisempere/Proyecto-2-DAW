<?php include __DIR__ . '/partials/header.php'; ?>

<!-- ════════════════════════════════════════════════════════════
     POLÍTICA DE PRIVACIDAD — Resumen ajustado a RGPD/LOPDGDD
     ════════════════════════════════════════════════════════════ -->
<section class="info-hero">
    <div class="container">
        <span class="info-badge"><i class="bi bi-shield-lock-fill"></i> Privacidad</span>
        <h1 class="info-title">Política de privacidad</h1>
        <p class="info-subtitle">
            Cómo recogemos, usamos y protegemos tus datos personales en GreenPoints.
        </p>
    </div>
</section>

<section class="info-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <article class="legal-prose">
                    <p class="legal-meta">Última actualización: <?= date('d/m/Y') ?></p>

                    <h2>1. Responsable del tratamiento</h2>
                    <p>
                        El responsable del tratamiento de los datos es el equipo de
                        <strong>GreenPoints</strong>, con dirección de contacto en
                        <em>info@greenpoints.com</em>. Para cualquier consulta puedes usar
                        el <a href="index.php?action=contacto">formulario de contacto</a>.
                    </p>

                    <h2>2. Datos que recogemos</h2>
                    <ul>
                        <li><strong>Datos de cuenta:</strong> nombre, correo electrónico y contraseña cifrada.</li>
                        <li><strong>Datos de actividad:</strong> registros de reciclaje, puntos acumulados y canjes realizados.</li>
                        <li><strong>Datos técnicos:</strong> dirección IP, tipo de navegador y cookies de sesión necesarias para mantener la autenticación.</li>
                    </ul>

                    <h2>3. Finalidad y base legal</h2>
                    <p>
                        Tratamos tus datos con las siguientes finalidades:
                    </p>
                    <ul>
                        <li>Permitir el registro y la autenticación en la plataforma (ejecución del contrato).</li>
                        <li>Calcular tus puntos y mostrarlos en el ranking (ejecución del contrato).</li>
                        <li>Enviarte comunicaciones sobre recompensas y novedades (consentimiento, revocable en cualquier momento).</li>
                        <li>Cumplir con obligaciones legales aplicables (obligación legal).</li>
                    </ul>

                    <h2>4. Conservación</h2>
                    <p>
                        Conservamos tus datos mientras tu cuenta esté activa. Si la cuenta
                        permanece inactiva más de 24 meses, podríamos anonimizarla o eliminarla
                        previo aviso al correo registrado.
                    </p>

                    <h2>5. Cesión a terceros</h2>
                    <p>
                        No vendemos ni cedemos tus datos a terceros con fines comerciales.
                        Sí utilizamos proveedores tecnológicos (hosting, envío de correo) que
                        actúan como encargados de tratamiento y cumplen el RGPD.
                    </p>

                    <h2>6. Tus derechos</h2>
                    <p>
                        Puedes ejercer en cualquier momento los derechos de:
                    </p>
                    <ul>
                        <li>Acceso a tus datos personales.</li>
                        <li>Rectificación de datos inexactos.</li>
                        <li>Supresión cuando ya no sean necesarios.</li>
                        <li>Oposición y limitación del tratamiento.</li>
                        <li>Portabilidad en formato estructurado.</li>
                    </ul>
                    <p>
                        Para ejercerlos basta con escribir a <em>info@greenpoints.com</em>
                        desde la dirección asociada a tu cuenta o utilizar el formulario de contacto.
                    </p>

                    <h2>7. Seguridad</h2>
                    <p>
                        Aplicamos medidas técnicas y organizativas para proteger los datos:
                        contraseñas cifradas con algoritmos modernos, conexiones HTTPS y
                        controles de acceso al servidor.
                    </p>

                    <h2>8. Cookies</h2>
                    <p>
                        Usamos una única cookie de sesión técnica
                        (<code>GREENPOINTS_SESSID</code>) necesaria para mantener la sesión
                        del usuario. No utilizamos cookies publicitarias ni de terceros con
                        fines de seguimiento.
                    </p>

                    <h2>9. Cambios en esta política</h2>
                    <p>
                        Podemos actualizar este texto para reflejar mejoras del servicio o
                        cambios legales. Las modificaciones se publicarán en esta misma página
                        con la nueva fecha de actualización.
                    </p>
                </article>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/partials/info_styles.php'; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
