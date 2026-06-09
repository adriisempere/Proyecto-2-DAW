<?php include __DIR__ . '/partials/header.php'; ?>

<!-- ════════════════════════════════════════════════════════════
     PÁGINA DE CONTACTO — Formulario informativo (sin backend)
     ════════════════════════════════════════════════════════════ -->
<section class="info-hero">
    <div class="container">
        <span class="info-badge"><i class="bi bi-envelope-paper-fill"></i> Contacto</span>
        <h1 class="info-title">Hablemos</h1>
        <p class="info-subtitle">
            ¿Tienes dudas, sugerencias o quieres colaborar como centro asociado?
            Escríbenos y te responderemos lo antes posible.
        </p>
    </div>
</section>

<section class="info-section">
    <div class="container">
        <div class="row g-4 justify-content-center">

            <!-- Información de contacto -->
            <div class="col-lg-4">
                <div class="info-card h-100">
                    <h3 class="mb-3">Canales directos</h3>

                    <div class="contact-info-item">
                        <i class="bi bi-envelope-fill"></i>
                        <div>
                            <strong>Correo electrónico</strong>
                            <span>info@greenpoints.com</span>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <i class="bi bi-telephone-fill"></i>
                        <div>
                            <strong>Teléfono</strong>
                            <span>+34 900 123 456</span>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <i class="bi bi-geo-alt-fill"></i>
                        <div>
                            <strong>Oficina</strong>
                            <span>Madrid, España</span>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <i class="bi bi-clock-fill"></i>
                        <div>
                            <strong>Horario de soporte</strong>
                            <span>Lun – Vie · 9:00 a 18:00</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="col-lg-7">
                <div class="info-card h-100 contact-form">
                    <h3 class="mb-3">Envíanos un mensaje</h3>

                    <!-- Formulario informativo: sin envío real al servidor.
                         Solo confirma el "envío" del lado del cliente para no
                         introducir un endpoint de email que requiera SMTP. -->
                    <form id="contactForm" onsubmit="contactSubmit(event)">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="cName">Nombre</label>
                                <input type="text" class="form-control" id="cName" required maxlength="80">
                            </div>
                            <div class="col-md-6">
                                <label for="cEmail">Correo electrónico</label>
                                <input type="email" class="form-control" id="cEmail" required maxlength="120">
                            </div>
                            <div class="col-12">
                                <label for="cTopic">Tema</label>
                                <select class="form-select" id="cTopic" required>
                                    <option value="">Selecciona un motivo</option>
                                    <option>Soporte de usuario</option>
                                    <option>Recompensas / canjes</option>
                                    <option>Centro asociado</option>
                                    <option>Prensa y comunicación</option>
                                    <option>Otro</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="cMessage">Mensaje</label>
                                <textarea class="form-control" id="cMessage" rows="5" required maxlength="1500"></textarea>
                            </div>
                            <div class="col-12 form-check ms-2">
                                <input class="form-check-input" type="checkbox" id="cConsent" required>
                                <label class="form-check-label small text-muted" for="cConsent">
                                    He leído la <a href="index.php?action=privacidad">política de privacidad</a>
                                    y acepto el tratamiento de mis datos para responder a esta consulta.
                                </label>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-success btn-lg rounded-pill px-4">
                                    <i class="bi bi-send-fill me-2"></i>Enviar mensaje
                                </button>
                            </div>
                        </div>
                    </form>

                    <div id="contactOk" class="alert alert-success mt-3 d-none" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        ¡Gracias! Hemos recibido tu mensaje y te responderemos en menos de 24 horas.
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
/* Confirmación cliente-only: evitamos depender de un backend SMTP en hosting
   compartido. Cuando exista un endpoint real, sustituir por fetch(...). */
function contactSubmit(ev) {
    ev.preventDefault();
    document.getElementById('contactForm').classList.add('d-none');
    document.getElementById('contactOk').classList.remove('d-none');
}
</script>

<?php include __DIR__ . '/partials/info_styles.php'; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
