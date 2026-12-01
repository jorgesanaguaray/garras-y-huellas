<?php
declare(strict_types=1);

function commerce_render_about(): void
{
    $team = [
        ['nombre' => 'Romina Luna Peñafiel', 'foto' => 'romina', 'rol' => 'Análisis y requisitos'],
        ['nombre' => 'Evelyn Pérez Abad', 'foto' => 'evelyn', 'rol' => 'Interfaz de usuario'],
        ['nombre' => 'Solange Saa Chichande', 'foto' => 'solange', 'rol' => 'Pruebas y validación'],
        ['nombre' => 'Jorge Sanaguaray Gusqui', 'foto' => 'jorge', 'rol' => 'Desarrollo backend'],
        ['nombre' => 'Dayanna Solís Calderón', 'foto' => 'dayanna', 'rol' => 'Documentación e indicadores KPI'],
    ];
    ?>
    <section class="about-hero" aria-labelledby="about-title">
        <div class="about-hero-copy">
            <span class="eyebrow">EL EQUIPO DETRÁS DEL PROYECTO</span>
            <h1 id="about-title">Quiénes somos</h1>
            <p>En Garras &amp; Huellas, el cariño por las mascotas inspira una experiencia de compra cercana y fácil de recorrer.</p>
            <p>Somos un equipo de estudiantes que convierte esa idea en un proyecto académico de tienda para mascotas.</p>
            <div class="about-actions">
                <a class="shop-button button-primary" href="<?= e(qs('catalogo')) ?>">Explorar el catálogo</a>
                <a class="shop-button button-secondary" href="#equipo">Conocer al equipo</a>
            </div>
        </div>
        <div class="about-hero-visual" aria-hidden="true">
            <?= commerce_hero_art() ?>
        </div>
    </section>

    <section id="historia" class="about-intro" aria-labelledby="about-purpose-title">
        <div class="section-heading">
            <div>
                <span class="eyebrow">NUESTRO PROPÓSITO</span>
                <h2 id="about-purpose-title">Un proyecto pensado para su día a día</h2>
            </div>
        </div>
        <p>Garras &amp; Huellas conecta el cuidado de las mascotas con sus necesidades de cada día. Nuestra propuesta reúne alimentos y accesorios en un espacio sencillo de recorrer, para que quienes comparten su vida con perros y gatos puedan explorar opciones y organizar su selección con claridad.</p>
        <p>Este sitio es un proyecto académico de Sistemas de Información Avanzada, desarrollado por el grupo 6 del paralelo 6SB de la Universidad Agraria del Ecuador. Integra el caso de un sistema veterinario con una tienda y un recorrido de compra de prueba.</p>
    </section>

    <div id="mision" class="about-purpose-grid">
        <section class="about-purpose-card" aria-labelledby="about-mission-title">
            <span class="eyebrow">LO QUE NOS MUEVE</span>
            <h2 id="about-mission-title">Nuestra misión</h2>
            <p>Acompañar a las familias en el cuidado cotidiano de sus mascotas, acercando alimentos y accesorios con información clara y una experiencia de selección sencilla, responsable y accesible.</p>
        </section>
        <section class="about-purpose-card" aria-labelledby="about-vision-title">
            <span class="eyebrow">HACIA DÓNDE QUEREMOS IR</span>
            <h2 id="about-vision-title">Nuestra visión</h2>
            <p>Construir un espacio digital de confianza para quienes cuidan de sus mascotas, que conecte sus necesidades con una experiencia cercana y siga mejorando a través de la escucha, la colaboración y el aprendizaje.</p>
        </section>
    </div>

    <section id="valores" class="about-values" aria-labelledby="about-values-title">
        <div class="section-heading">
            <div>
                <span class="eyebrow">NUESTROS VALORES</span>
                <h2 id="about-values-title">Lo que guía nuestras decisiones</h2>
            </div>
        </div>
        <div class="about-value-grid">
            <article class="about-value-card">
                <h3>Cuidado responsable</h3>
                <p>El bienestar de las mascotas inspira el propósito del proyecto y una comunicación respetuosa con quienes las acompañan.</p>
            </article>
            <article class="about-value-card">
                <h3>Claridad</h3>
                <p>Mostramos precios, disponibilidad y el carácter simulado del pago para que cada paso de la experiencia resulte comprensible.</p>
            </article>
            <article class="about-value-card">
                <h3>Colaboración</h3>
                <p>Reunimos análisis, diseño, programación, pruebas y documentación para aprender juntos y mejorar el resultado del equipo.</p>
            </article>
        </div>
    </section>

    <section class="about-services" aria-labelledby="about-services-title">
        <div class="section-heading">
            <div>
                <span class="eyebrow">LA EXPERIENCIA GARRAS &amp; HUELLAS</span>
                <h2 id="about-services-title">Qué puedes explorar</h2>
            </div>
        </div>
        <div class="about-service-grid">
            <article class="about-service-card">
                <h3>Alimentos y accesorios</h3>
                <p>Un catálogo inicial de ocho productos de demostración, organizado en las categorías Alimentos y Accesorios, con precios y disponibilidad.</p>
            </article>
            <article class="about-service-card">
                <h3>Tu carrito</h3>
                <p>Agrega productos, ajusta sus cantidades y revisa el total de tu selección antes de continuar con la confirmación.</p>
            </article>
            <article class="about-service-card">
                <h3>Pedidos de prueba</h3>
                <p>Confirma un pedido con pago SIMULADO y consulta su constancia para seguir el recorrido completo de la actividad académica.</p>
            </article>
        </div>
    </section>

    <section id="equipo" class="about-team" aria-labelledby="about-team-title">
        <div class="section-heading">
            <div>
                <span class="eyebrow">GRUPO 6 · PARALELO 6SB</span>
                <h2 id="about-team-title">Conoce a nuestro equipo</h2>
            </div>
        </div>
        <p>Cinco estudiantes de la Universidad Agraria del Ecuador, con tareas complementarias en el desarrollo de Garras &amp; Huellas.</p>
        <div class="about-team-grid">
            <?php foreach ($team as $member): ?>
                <article class="about-member">
                    <img class="about-member-photo"
                         src="assets/equipo/<?= e($member['foto']) ?>.jpg"
                         alt="Retrato de <?= e($member['nombre']) ?>"
                         width="420" height="420" loading="lazy" decoding="async">
                    <div class="about-member-body">
                        <h3><?= e($member['nombre']) ?></h3>
                        <p class="about-member-role"><?= e($member['rol']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="preguntas" class="about-faq" aria-labelledby="about-faq-title">
        <div class="section-heading">
            <div>
                <span class="eyebrow">PARA CONOCER EL PROYECTO</span>
                <h2 id="about-faq-title">Preguntas frecuentes</h2>
            </div>
        </div>
        <div class="about-faq-list">
            <details>
                <summary>¿Cómo funciona el pago de los pedidos?</summary>
                <p>El pago es SIMULADO. Al confirmar, se guarda un pedido de prueba con los productos, cantidades e importe de la actividad académica.</p>
            </details>
            <details>
                <summary>¿Dónde puedo volver a consultar un pedido?</summary>
                <p>En <a href="<?= e(qs('pedido')) ?>">Mis pedidos</a> aparecen hasta los diez pedidos más recientes de tu sesión de navegador. Cada constancia también ofrece un enlace privado que permite volver a consultar el detalle de ese pedido.</p>
            </details>
            <details>
                <summary>¿Qué datos debo usar para probar una compra?</summary>
                <p>Utiliza un nombre, correo y teléfono ficticios. Por ejemplo, puedes usar el correo <span>comprador@example.invalid</span>. Este entorno permite conocer el proceso sin facilitar datos personales reales.</p>
            </details>
            <details>
                <summary>¿Se realizan envíos o entregas reales?</summary>
                <p>El recorrido representa un retiro en clínica dentro del caso de estudio. En esta demostración no se gestionan envíos ni entregas reales.</p>
            </details>
        </div>
    </section>

    <section class="about-cta" aria-labelledby="about-cta-title">
        <div>
            <h2 id="about-cta-title">Explora lo que hemos creado</h2>
            <p>Recorre el catálogo y conoce la experiencia de compra de Garras &amp; Huellas.</p>
        </div>
        <a class="shop-button button-primary" href="<?= e(qs('catalogo')) ?>">Ver el catálogo</a>
    </section>
    <?php
}
