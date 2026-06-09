<?php include __DIR__ . '/partials/header.php'; ?>

<!-- ════════════════════════════════════════════════════════════
     PÁGINA FAQ — Preguntas frecuentes
     ════════════════════════════════════════════════════════════ -->
<section class="info-hero">
    <div class="container">
        <span class="info-badge"><i class="bi bi-patch-question-fill"></i> Preguntas frecuentes</span>
        <h1 class="info-title">Resolvemos tus dudas</h1>
        <p class="info-subtitle">
            Las preguntas más habituales sobre cómo funciona GreenPoints, los puntos
            y el canje de recompensas.
        </p>
    </div>
</section>

<section class="info-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="accordion faq-accordion" id="faqAccordion">

                    <?php
                    /* Las preguntas se renderizan desde un array para evitar
                       repetir el mismo bloque de markup en cada item. */
                    $faqs = [
                        [
                            'q' => '¿Qué es GreenPoints?',
                            'a' => 'GreenPoints es una plataforma que recompensa a las personas que reciclan. Cada vez que llevas materiales a un centro asociado y registras la entrega, ganas puntos canjeables por descuentos y productos sostenibles.',
                        ],
                        [
                            'q' => '¿Cuánto cuesta darse de alta?',
                            'a' => 'El registro es totalmente gratuito y siempre lo será. Solo necesitas un correo electrónico válido.',
                        ],
                        [
                            'q' => '¿Cómo se calculan los puntos?',
                            'a' => 'Cada material tiene una equivalencia en puntos por kilogramo. Por ejemplo, el plástico y el vidrio suman más puntos que el papel debido a su mayor impacto ambiental al reciclarse.',
                        ],
                        [
                            'q' => '¿Cuándo caducan los puntos?',
                            'a' => 'Los puntos no caducan mientras tu cuenta permanezca activa. Si pasas más de 24 meses sin actividad podríamos archivar el saldo; te avisaríamos por email antes.',
                        ],
                        [
                            'q' => '¿Qué tipos de materiales puedo reciclar?',
                            'a' => 'Actualmente aceptamos plástico, papel y cartón, vidrio, metal y residuos orgánicos. Estamos ampliando el listado con baterías y aparatos electrónicos en algunos centros piloto.',
                        ],
                        [
                            'q' => '¿Puedo registrar reciclaje hecho en casa?',
                            'a' => 'Solo se admiten registros validados en un centro asociado. Esto garantiza que el material recibe el tratamiento correcto y que las cifras de impacto son reales.',
                        ],
                        [
                            'q' => '¿Cómo canjeo mis puntos?',
                            'a' => 'En la sección Tienda encontrarás todas las recompensas disponibles con su coste en puntos. Al canjear recibirás un código o un cupón por correo electrónico.',
                        ],
                        [
                            'q' => '¿Mis datos están seguros?',
                            'a' => 'Sí. Todas las contraseñas se almacenan cifradas y las comunicaciones viajan por HTTPS. Puedes leer los detalles en nuestra política de privacidad.',
                        ],
                        [
                            'q' => '¿Puedo eliminar mi cuenta?',
                            'a' => 'Por supuesto. Escríbenos desde el formulario de contacto indicando el email de la cuenta y procederemos a borrarla en un plazo máximo de 30 días.',
                        ],
                        [
                            'q' => '¿Funciona fuera de España?',
                            'a' => 'Por ahora la red de centros se limita al territorio español. Estamos trabajando con socios europeos para extender la cobertura próximamente.',
                        ],
                    ];

                    foreach ($faqs as $i => $item):
                        $id = 'faq' . $i;
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#<?= $id ?>"
                                    aria-expanded="false" aria-controls="<?= $id ?>">
                                <?= htmlspecialchars($item['q']) ?>
                            </button>
                        </h2>
                        <div id="<?= $id ?>" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <?= htmlspecialchars($item['a']) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                </div>

                <div class="info-cta mt-5">
                    <h2>¿Sigues con dudas?</h2>
                    <p>Si tu pregunta no está en la lista, escríbenos y te ayudamos.</p>
                    <a href="index.php?action=contacto" class="btn btn-success btn-lg rounded-pill px-4">
                        <i class="bi bi-chat-dots-fill me-2"></i>Hablar con soporte
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/partials/info_styles.php'; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
