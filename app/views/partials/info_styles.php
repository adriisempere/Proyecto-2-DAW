<?php /* Estilos compartidos para páginas informativas (ayuda, faq, privacidad, términos, contacto) */ ?>
<style>
/* Encabezado verde corporativo para páginas informativas */
.info-hero {
    background: linear-gradient(135deg, #0f5132 0%, #198754 50%, #20c997 100%);
    color: #fff;
    padding: 4.5rem 1rem 5rem;
    position: relative;
    overflow: hidden;
    text-align: center;
}
.info-hero::after {
    content: "";
    position: absolute; inset: 0;
    background:
        radial-gradient(circle at 20% 20%, rgba(255,255,255,0.18), transparent 45%),
        radial-gradient(circle at 80% 80%, rgba(0,0,0,0.18), transparent 50%);
    pointer-events: none;
}
.info-hero > .container { position: relative; z-index: 1; }
.info-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.35);
    color: #fff;
    padding: 0.45rem 1rem;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
    backdrop-filter: blur(6px);
}
.info-title {
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 800;
    margin: 1rem 0 0.75rem;
    text-shadow: 0 2px 8px rgba(0,0,0,0.30);
}
.info-subtitle {
    font-size: 1.05rem;
    max-width: 720px;
    margin: 0 auto;
    color: rgba(255,255,255,0.92);
}

/* Cuerpo de la página */
.info-section {
    padding: 3.5rem 0 4rem;
    background: #f8fbf8;
}
.info-card {
    background: #fff;
    border: 1px solid rgba(15,81,50,0.08);
    border-radius: 16px;
    padding: 1.6rem;
    height: 100%;
    box-shadow: 0 4px 14px rgba(15,81,50,0.05);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.info-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 30px rgba(15,81,50,0.12);
}
.info-card-icon {
    width: 56px; height: 56px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    margin-bottom: 1rem;
}
.info-card h3 {
    font-size: 1.15rem;
    font-weight: 700;
    color: #14352a;
    margin-bottom: 0.5rem;
}
.info-card p {
    color: #4b5b54;
    font-size: 0.95rem;
    line-height: 1.55;
    margin-bottom: 0.85rem;
}
.info-link {
    color: #198754;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    transition: gap 0.2s ease;
}
.info-link:hover { gap: 0.55rem; color: #0f5132; }

/* Llamada a la acción al final de las páginas */
.info-cta {
    background: linear-gradient(135deg, #ecfdf5, #d1fae5);
    border: 1px solid rgba(22,163,74,0.20);
    border-radius: 20px;
    padding: 2.5rem 1.5rem;
    text-align: center;
}
.info-cta h2 {
    font-weight: 800;
    color: #14352a;
    margin-bottom: 0.5rem;
    font-size: 1.6rem;
}
.info-cta p {
    color: #41584d;
    margin-bottom: 1.25rem;
}

/* Bloques de texto largo (privacidad, términos) */
.legal-prose {
    background: #fff;
    border-radius: 16px;
    padding: 2rem 2.25rem;
    box-shadow: 0 4px 14px rgba(15,81,50,0.05);
    color: #2c3a33;
    line-height: 1.7;
}
.legal-prose h2 {
    color: #0f5132;
    font-size: 1.25rem;
    font-weight: 700;
    margin-top: 1.75rem;
    margin-bottom: 0.6rem;
    padding-bottom: 0.4rem;
    border-bottom: 2px solid #d1fae5;
}
.legal-prose h2:first-of-type { margin-top: 0; }
.legal-prose p, .legal-prose li { font-size: 0.97rem; }
.legal-prose ul { padding-left: 1.25rem; }
.legal-prose strong { color: #14352a; }
.legal-meta {
    font-size: 0.85rem;
    color: #6b7d75;
    margin-bottom: 1.25rem;
}

/* Acordeón FAQ */
.faq-accordion .accordion-item {
    border: 1px solid rgba(15,81,50,0.10);
    border-radius: 14px !important;
    overflow: hidden;
    margin-bottom: 0.75rem;
    background: #fff;
}
.faq-accordion .accordion-button {
    font-weight: 600;
    color: #14352a;
    background: #fff;
}
.faq-accordion .accordion-button:not(.collapsed) {
    color: #0f5132;
    background: #ecfdf5;
    box-shadow: none;
}
.faq-accordion .accordion-button:focus { box-shadow: 0 0 0 .2rem rgba(22,163,74,0.20); }
.faq-accordion .accordion-body { color: #41584d; line-height: 1.65; }

/* Formulario de contacto */
.contact-form .form-control,
.contact-form .form-select {
    border-radius: 12px;
    border: 1px solid #d6e4dc;
    padding: 0.7rem 0.95rem;
}
.contact-form .form-control:focus,
.contact-form .form-select:focus {
    border-color: #198754;
    box-shadow: 0 0 0 .2rem rgba(25,135,84,0.15);
}
.contact-form label { font-weight: 600; color: #14352a; margin-bottom: 0.35rem; }
.contact-info-item {
    display: flex;
    gap: 0.85rem;
    align-items: flex-start;
    background: #fff;
    border: 1px solid rgba(15,81,50,0.08);
    border-radius: 14px;
    padding: 1rem 1.1rem;
    margin-bottom: 0.85rem;
}
.contact-info-item i {
    color: #198754;
    font-size: 1.3rem;
    line-height: 1;
    margin-top: 0.15rem;
}
.contact-info-item strong { display: block; color: #14352a; margin-bottom: 0.15rem; }
.contact-info-item span { color: #4b5b54; font-size: 0.93rem; }
</style>
