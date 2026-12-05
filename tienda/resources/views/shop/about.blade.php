@extends('layouts.store')
@section('title', 'Quiénes somos')
@section('content')
<div class="container">
    <section class="about-hero" aria-labelledby="about-title">
        <span class="eyebrow">QUIÉNES SOMOS · CUIDADO QUE ACOMPAÑA</span>
        <h1 id="about-title">Unidos por las huellas<br>que alegran nuestros días.</h1>
        <p>{{ $store->about ?: 'Garras y Huellas reúne alimentos y accesorios para acompañar el cuidado cotidiano de perros y gatos. Queremos que explorar, elegir y organizar sus favoritos sea una experiencia clara y cercana.' }}</p>
        <a href="{{ route('catalog') }}" class="button button-primary">Explorar el catálogo @include('shop.partials.icon', ['name' => 'arrow'])</a>
        <span class="about-hero-paw" aria-hidden="true">@include('shop.partials.icon', ['name' => 'paw'])</span>
    </section>

    <section class="values-section about-story" aria-labelledby="about-story-title">
        <div class="section-heading"><div><span class="eyebrow">NUESTRA HISTORIA</span><h2 id="about-story-title">Una idea que crece con cada huella</h2></div></div>
        <p class="section-intro">Garras y Huellas nació como un proyecto académico para conectar el cuidado de las mascotas con sus necesidades de cada día. Hoy reúne una tienda de alimentos y accesorios con cuentas personales, un carrito de compras y un historial para consultar cada pedido.</p>
        <p>Creemos que elegir para una mascota debe ser sencillo: conocer la presentación de cada producto, revisar su precio y disponibilidad y tener a mano el detalle de la compra. Los pedidos y el inventario se registran en la tienda; el pago se realiza exclusivamente con tarjetas de prueba, sin cobros bancarios.</p>
    </section>

    <div class="mission-grid" id="mision">
        <section class="mission-card" aria-labelledby="about-mission-title">
            <span class="eyebrow">LO QUE NOS MUEVE</span><h2 id="about-mission-title">Nuestra misión</h2>
            <p>{{ $store->mission ?: 'Acompañar a las familias en el cuidado cotidiano de sus mascotas, acercando alimentos y accesorios con información clara y una experiencia de selección sencilla, responsable y accesible.' }}</p>
        </section>
        <section class="mission-card vision-card" aria-labelledby="about-vision-title">
            <span class="eyebrow">HACIA DÓNDE QUEREMOS IR</span><h2 id="about-vision-title">Nuestra visión</h2>
            <p>{{ $store->vision ?: 'Construir un espacio digital de confianza para quienes cuidan de sus mascotas, que conecte sus necesidades con una experiencia cercana y siga mejorando a través de la escucha, la colaboración y el aprendizaje.' }}</p>
        </section>
    </div>

    <section class="values-section" aria-labelledby="about-values-title">
        <div class="section-heading"><div><span class="eyebrow">NUESTROS VALORES</span><h2 id="about-values-title">Lo que guía nuestras decisiones</h2></div></div>
        <div class="values-grid">
            <article>@include('shop.partials.icon', ['name' => 'heart'])<h3>Cuidado responsable</h3><p>El bienestar de las mascotas inspira el propósito de nuestro proyecto y la atención a sus necesidades cotidianas.</p></article>
            <article>@include('shop.partials.icon', ['name' => 'check'])<h3>Claridad</h3><p>Presentamos productos, precios, existencias y el carácter simulado del pago para que cada paso resulte comprensible.</p></article>
            <article>@include('shop.partials.icon', ['name' => 'paw'])<h3>Colaboración</h3><p>Reunimos análisis, diseño, programación, pruebas y documentación para mejorar juntos la experiencia.</p></article>
        </div>
    </section>

    <section class="values-section" aria-labelledby="about-shopping-title">
        <div class="section-heading"><div><span class="eyebrow">LA EXPERIENCIA GARRAS Y HUELLAS</span><h2 id="about-shopping-title">Qué encontrarás en nuestra tienda</h2></div></div>
        <div class="values-grid">
            <article>@include('shop.partials.icon', ['name' => 'search'])<h3>Alimentos y accesorios</h3><p>Explora las categorías, busca un producto y consulta su descripción, presentación, precio y existencias antes de elegir.</p></article>
            <article>@include('shop.partials.icon', ['name' => 'cart'])<h3>Un carrito para ti</h3><p>Agrega tus favoritos, ajusta las cantidades o retira artículos. Revisa el total y confirma tus datos antes de registrar el pedido.</p></article>
            <article>@include('shop.partials.icon', ['name' => 'check'])<h3>Tus pedidos, a mano</h3><p>Consulta desde tu cuenta el número, los artículos, el importe y el estado de cada compra. El historial conserva el detalle aunque el catálogo cambie.</p></article>
        </div>
    </section>

    <section class="team-section" id="equipo" aria-labelledby="about-team-title">
        <div class="section-heading"><div><span class="eyebrow">EL EQUIPO DETRÁS DEL PROYECTO</span><h2 id="about-team-title">Conoce a nuestro equipo</h2></div></div>
        <p class="section-intro">Somos cinco estudiantes del grupo 6, paralelo 6SB, de la Universidad Agraria del Ecuador. Compartimos el propósito de crear una experiencia de compra clara y útil para quienes cuidan de sus mascotas.</p>
        <div class="team-grid">
            @foreach([
                ['romina', 'Romina Luna Peñafiel', 'Análisis y requisitos'],
                ['evelyn', 'Evelyn Pérez Abad', 'Interfaz de usuario'],
                ['solange', 'Solange Saa Chichande', 'Pruebas y validación'],
                ['jorge', 'Jorge Sanaguaray Gusqui', 'Desarrollo backend'],
                ['dayanna', 'Dayanna Solís Calderón', 'Documentación e indicadores'],
            ] as [$photo, $name, $role])
                <article class="team-card">
                    <img src="{{ asset('assets/equipo/'.$photo.'.jpg') }}" alt="Retrato de {{ $name }}" width="420" height="420" loading="lazy" decoding="async">
                    <div><h3>{{ $name }}</h3><p>{{ $role }}</p></div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="faq-section" id="preguntas" aria-labelledby="about-faq-title">
        <div><span class="eyebrow">ESTAMOS CONTIGO</span><h2 id="about-faq-title">Preguntas frecuentes</h2><p>Respuestas para explorar la tienda y seguir tus pedidos con tranquilidad.</p></div>
        <div class="faq-items">
            <details><summary>¿Necesito una cuenta para comprar?</summary><p>Sí. Regístrate con tu nombre, correo y contraseña, o inicia sesión si ya tienes una cuenta. Así tu carrito y tus pedidos quedan asociados a tu usuario.</p></details>
            <details><summary>¿Cómo encuentro productos y consulto su disponibilidad?</summary><p>En el catálogo puedes buscar por nombre, explorar categorías y ordenar por precio. La ficha muestra las unidades disponibles. Las existencias se vuelven a comprobar al confirmar la compra; agregar al carrito no reserva unidades.</p></details>
            <details><summary>¿Cómo funciona el pago?</summary><p>El pago es simulado y no genera cobros bancarios. Usa la tarjeta ficticia <strong>4242 4242 4242 4242</strong> para aprobar o <strong>4000 0000 0000 0002</strong> para probar un rechazo, una fecha futura y un código de tres cifras. No introduzcas datos de una tarjeta bancaria real.</p></details>
            <details><summary>¿Qué incluye el total de mi compra?</summary><p>Los precios del catálogo son la base de cada producto. Antes de confirmar verás el subtotal, el IVA según la tarifa de cada artículo y la entrega elegida. Algunos alimentos tienen IVA 0%. El pedido guarda este desglose y puedes imprimir su constancia desde «Mis pedidos».</p></details>
            <details><summary>¿Puedo retirar mi pedido o pedir un envío?</summary><p>En la confirmación elige entre los métodos habilitados por la tienda. El retiro no tiene costo; el envío local o nacional muestra su tarifa final y un plazo estimado. El total se actualiza al cambiar de método. La cobertura y la entrega física se coordinan con la administración.</p></details>
            <details><summary>¿Dónde consulto mis pedidos?</summary><p>Abre <a href="{{ route('orders') }}">Mis pedidos</a> después de iniciar sesión. Allí encontrarás el historial asociado a tu cuenta, el estado de cada pedido y sus artículos, cantidades y precios registrados.</p></details>
            <details><summary>¿Puedo cancelar un pedido?</summary><p>Puedes cancelarlo desde su detalle mientras siga confirmado y aún no esté en preparación. El pedido permanece en tu historial y sus unidades regresan al inventario. Cuando ya esté en preparación, consulta con la administración de la tienda.</p></details>
            <details><summary>¿Se realizan entregas o cobros reales?</summary><p>Este proyecto permite probar el proceso de compra y registrar una dirección de entrega. No se contrata transporte ni se cobra dinero desde esta web. Los estados del pedido permiten demostrar su seguimiento; no constituyen una promesa de entrega física.</p></details>
            <details>
                <summary>¿Recibiré correos de la tienda?</summary>
                <p>
                    @if(config('shop.mail_enabled', false))
                        Los mensajes de la tienda se envían al correo asociado a tu cuenta. Consulta también tus pedidos desde la web.
                    @else
                        El envío de correos está desactivado temporalmente. Puedes registrarte e ingresar sin verificar el correo. El estado y la constancia de cada pedido se consultan desde tu cuenta.
                    @endif
                </p>
            </details>
            <details>
                <summary>¿Qué hago si olvidé mi contraseña?</summary>
                <p>
                    @if(config('shop.mail_enabled', false))
                        Selecciona «Olvidé mi contraseña» en el inicio de sesión y solicita las instrucciones de recuperación para el correo de tu cuenta.
                    @else
                        Mientras el envío de correos esté desactivado, solicita al administrador que restablezca tu acceso. El formulario de recuperación no envía mensajes en este momento.
                    @endif
                    Si ya tienes acceso, puedes cambiar tu contraseña desde «Mi cuenta» indicando la actual.
                </p>
            </details>
        </div>
    </section>

    @if($store->contact_email || $store->phone || $store->address)
        <section class="mission-card" aria-labelledby="about-contact-title">
            <span class="eyebrow">HABLEMOS</span><h2 id="about-contact-title">Contacto con la tienda</h2>
            @if($store->contact_email)<p>Correo: <a href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a></p>@endif
            @if($store->phone)<p>Teléfono: {{ $store->phone }}</p>@endif
            @if($store->address)<p>{{ $store->address }}</p>@endif
        </section>
    @endif

    <section class="about-cta"><div><span class="eyebrow">SU PRÓXIMO FAVORITO ESTÁ AQUÍ</span><h2>Pequeños cuidados.<br>Grandes momentos.</h2></div><a href="{{ route('catalog') }}" class="button button-primary">Ver el catálogo @include('shop.partials.icon', ['name' => 'arrow'])</a></section>
</div>
@endsection
