<?php include __DIR__ . '/partials/header.php'; ?>

<!-- ════════════════════════════════════════════════════════════
     PÁGINA DE AYUDA — Guía rápida de uso de GreenPoints
     ════════════════════════════════════════════════════════════ -->
<section class="info-hero">
    <div class="container">
        <span class="info-badge"><i class="bi bi-life-preserver"></i> Centro de ayuda</span>
        <h1 class="info-title">¿Necesitas ayuda?</h1>
        <p class="info-subtitle">
            Aprende a sacar el máximo partido a GreenPoints: registrar reciclaje,
            sumar puntos y canjearlos por recompensas.
        </p>
    </div>
</section>

<section class="info-section">
    <div class="container">
        <div class="row g-4">

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#dcfce7,#bbf7d0);color:#16a34a;">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <h3>1. Crea tu cuenta</h3>
                    <p>Regístrate gratis en menos de un minuto con tu correo electrónico. Solo necesitas un nombre, un email y una contraseña.</p>
                    <a href="index.php?action=register" class="info-link">Crear cuenta <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#dbeafe,#bfdbfe);color:#2563eb;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <h3>2. Localiza un centro</h3>
                    <p>Consulta el mapa de centros de reciclaje cercanos a tu ubicación y elige el más conveniente para depositar tus residuos.</p>
                    <a href="index.php?action=centros" class="info-link">Ver centros <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#fef3c7,#fde68a);color:#d97706;">
                        <i class="bi bi-recycle"></i>
                    </div>
                    <h3>3. Registra tu reciclaje</h3>
                    <p>Indica el tipo de material y la cantidad reciclada. El sistema calcula automáticamente los puntos ganados.</p>
                    <a href="index.php?action=registro_create" class="info-link">Registrar ahora <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#fce7f3,#fbcfe8);color:#db2777;">
                        <i class="bi bi-gift-fill"></i>
                    </div>
                    <h3>4. Canjea recompensas</h3>
                    <p>Visita la tienda y cambia tus puntos por descuentos, productos sostenibles o tarjetas regalo de marcas colaboradoras.</p>
                    <a href="index.php?action=tienda" class="info-link">Ver tienda <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#e0e7ff,#c7d2fe);color:#4f46e5;">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <h3>5. Sube en el ranking</h3>
                    <p>Compite de forma sana con el resto de la comunidad y consulta tu posición en el ranking global.</p>
                    <a href="index.php?action=ranking" class="info-link">Ver ranking <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="info-card">
                    <div class="info-card-icon" style="background:linear-gradient(135deg,#cffafe,#a5f3fc);color:#0891b2;">
                        <i class="bi bi-bar-chart-fill"></i>
                    </div>
                    <h3>6. Sigue tu progreso</h3>
                    <p>En tu perfil verás kilogramos reciclados, CO₂ ahorrado y tu evolución por material a lo largo del tiempo.</p>
                    <a href="index.php?action=perfil" class="info-link">Ir al perfil <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

        </div>

        <div class="info-cta mt-5">
            <h2>¿No has encontrado lo que buscabas?</h2>
            <p>Escríbenos y un miembro del equipo te responderá en menos de 24 horas.</p>
            <a href="index.php?action=contacto" class="btn btn-success btn-lg rounded-pill px-4">
                <i class="bi bi-envelope-fill me-2"></i>Contactar con soporte
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/partials/info_styles.php'; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
