<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Prosistek Perú - Soluciones Tecnológicas Integrales</title>

    <link rel="stylesheet" href="{{ asset('css/prosistek.css') }}" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Montserrat:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    />

    <style>
        .blur-overlay {
            filter: blur(5px);
            transition: filter 0.5s ease-in-out;
        }

        .domain-alert-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: visibility 0s, opacity 0.5s ease;
        }

        .domain-alert-modal.active {
            visibility: visible;
            opacity: 1;
        }

        .domain-alert-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .domain-alert-modal.active .domain-alert-content {
            transform: scale(1);
        }

        .domain-alert-content .icon-warning {
            font-size: 60px;
            color: #ffc107;
            margin-bottom: 20px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        .domain-alert-content h3 {
            font-family: 'Montserrat', sans-serif;
            color: #dc3545;
            margin-bottom: 10px;
        }

        .domain-alert-content p {
            font-family: 'Open Sans', sans-serif;
            line-height: 1.6;
            color: #333;
            margin-bottom: 20px;
        }

        .domain-alert-content .action-button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .domain-alert-content .action-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="container nav-container">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-server" style="color: orange"></i>
                    PROSISTEK PERÚ
                </div>
            </div>
            <nav class="nav-links" id="nav-menu">
                <a href="#inicio" class="nav-item"
                    ><i class="fas fa-home" style="color: orange"></i> Inicio</a
                >
                <a href="#servicios" class="nav-item"
                    ><i class="fas fa-cogs" style="color: orange"></i> Servicios</a
                >
                <a href="#herramientas" class="nav-item"
                    ><i class="fas fa-tools" style="color: orange"></i> Herramientas</a
                >
                <a href="#contacto" class="nav-item"
                    ><i class="fas fa-envelope" style="color: orange"></i> Contacto</a
                >
            </nav>
            <div class="social-icons-container">
                <div class="social-icons">
                    <a
                        href="https://www.facebook.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Síguenos en Facebook"
                        ><i class="fab fa-facebook-f"></i
                    ></a>
                    <a
                        href="https://www.youtube.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Visítanos en YouTube"
                        ><i class="fab fa-youtube"></i
                    ></a>
                    <a
                        href="https://www.tiktok.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Síguenos en TikTok"
                        ><i class="fab fa-tiktok"></i
                    ></a>
                    <a
                        href="https://www.instagram.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Síguenos en Instagram"
                        ><i class="fab fa-instagram"></i
                    ></a>
                </div>
            </div>
            <button class="menu-toggle" id="menu-toggle" aria-label="Menú">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </button>
        </div>
    </header>

    <main id="main-content">
        <section class="hero section-padding" id="inicio">
            <div class="container">
                <div class="hero-content">
                    <h1 class="titulo">Transformamos tu Mundo Digital</h1>
                    <h2 class="subtitulo">Soluciones tecnológicas que impulsan tu crecimiento</h2>
                    <p>
                        En Prosistek Perú combinamos innovación y experiencia para ofrecerte
                        servicios tecnológicos de alta calidad que optimizan tu negocio y
                        garantizan resultados excepcionales.
                    </p>
                    <div class="hero-buttons">
                        <a href="#servicios" class="primary-button"
                            >Conoce nuestros servicios</a
                        >
                    </div>
                </div>
                <div class="hero-image">
                    <i class="fas fa-laptop-code" style="color: orange"></i>
                </div>
            </div>
        </section>

        <section class="servicios section-padding" id="servicios">
            <div class="container">
                <h2 class="section-title">
                    <i class="fas fa-cogs section-icon" style="color: orange"></i>
                    Servicios Especializados
                </h2>
                <p class="section-description">
                    En Prosistek Perú, te ofrecemos un abanico de soluciones tecnológicas
                    diseñadas para optimizar, proteger y hacer crecer tu entorno digital.
                </p>

                <div class="carousel-container">
                    <button
                        class="carousel-control prev-btn"
                        id="servicios-prev"
                        aria-label="Anterior"
                    >
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <div class="servicios-carousel">
                        <div class="carousel-track">
                            <div class="card servicio-card" data-servicio="reparacion">
                                <div class="card-icon"><i class="fas fa-tools"></i></div>
                                <h3>Reparación Integral de Computadoras</h3>
                                <p>
                                    Diagnóstico avanzado y reparación eficiente de hardware y
                                    software. Recuperamos tu productividad rápidamente.
                                </p>
                                <button
                                    class="ver-mas-btn"
                                    data-target="detalle-reparacion"
                                >
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-reparacion">
                                    <p>
                                        Nuestro equipo técnico especializado aborda desde fallas de
                                        hardware complejas hasta problemas de software, incluyendo
                                        la eliminación de malware, la recuperación de datos perdidos
                                        y la optimización del rendimiento de tu equipo.
                                    </p>
                                    <a href="#contacto" class="action-link"
                                        >Solicitar servicio</a
                                    >
                                </div>
                            </div>

                            <div class="card servicio-card" data-servicio="mantenimiento">
                                <div class="card-icon"><i class="fas fa-laptop"></i></div>
                                <h3>Mantenimiento Proactivo</h3>
                                <p>
                                    Anticipa problemas y asegura un rendimiento óptimo con nuestro
                                    mantenimiento preventivo especializado.
                                </p>
                                <button
                                    class="ver-mas-btn"
                                    data-target="detalle-mantenimiento"
                                >
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-mantenimiento">
                                    <p>
                                        Implementamos rutinas de mantenimiento que incluyen
                                        limpieza física y lógica, actualizaciones de sistema,
                                        gestión de controladores y monitorización de la salud del
                                        sistema para prevenir costosos fallos.
                                    </p>
                                    <a href="#contacto" class="action-link"
                                        >Agendar mantenimiento</a
                                    >
                                </div>
                            </div>

                            <div class="card servicio-card" data-servicio="redes">
                                <div class="card-icon"><i class="fas fa-network-wired"></i></div>
                                <h3>Soluciones de Redes Inteligentes</h3>
                                <p>
                                    Diseño, instalación y gestión de redes robustas y seguras para
                                    hogares y empresas de todos los tamaños.
                                </p>
                                <button class="ver-mas-btn" data-target="detalle-redes">
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-redes">
                                    <p>
                                        Creamos infraestructuras de red personalizadas, tanto
                                        cableadas como inalámbricas, configurando routers, switches
                                        y firewalls para asegurar una conectividad confiable, rápida
                                        y protegida.
                                    </p>
                                    <a href="#contacto" class="action-link">Consultar opciones</a>
                                </div>
                            </div>

                            <div class="card servicio-card" data-servicio="seguridad">
                                <div class="card-icon"><i class="fas fa-shield-alt"></i></div>
                                <h3>Blindaje Digital y Seguridad</h3>
                                <p>
                                    Protege tu información valiosa con nuestras soluciones
                                    integrales de seguridad informática y prevención de riesgos.
                                </p>
                                <button class="ver-mas-btn" data-target="detalle-seguridad">
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-seguridad">
                                    <p>
                                        Ofrecemos desde la implementación de software antivirus
                                        avanzado y firewalls de última generación hasta la
                                        configuración de copias de seguridad automáticas y planes de
                                        recuperación ante desastres.
                                    </p>
                                    <a href="#contacto" class="action-link">Protege tu negocio</a>
                                </div>
                            </div>

                            <div class="card servicio-card" data-servicio="soporte">
                                <div class="card-icon"><i class="fas fa-headset"></i></div>
                                <h3>Soporte Técnico 24/7</h3>
                                <p>
                                    Asistencia técnica profesional cuando más la necesitas,
                                    resolviendo tus incidencias de forma remota o presencial.
                                </p>
                                <button class="ver-mas-btn" data-target="detalle-soporte">
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-soporte">
                                    <p>
                                        Nuestro equipo de soporte técnico está disponible para
                                        ayudarte con la configuración de software, el diagnóstico de
                                        problemas, la resolución de fallos y el asesoramiento
                                        experto.
                                    </p>
                                    <a href="#contacto" class="action-link">Contratar soporte</a>
                                </div>
                            </div>

                            <div class="card servicio-card" data-servicio="desarrollo">
                                <div class="card-icon"><i class="fas fa-code"></i></div>
                                <h3>Desarrollo de Software a Medida</h3>
                                <p>
                                    Creamos soluciones de software personalizadas que se adaptan
                                    perfectamente a tus necesidades empresariales únicas.
                                </p>
                                <button class="ver-mas-btn" data-target="detalle-desarrollo">
                                    Ver más <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="detalle-servicio" id="detalle-desarrollo">
                                    <p>
                                        Desde aplicaciones web y móviles hasta sistemas de gestión
                                        empresarial y automatización de procesos, nuestro equipo de
                                        desarrollo transforma tus ideas en soluciones de software
                                        innovadoras.
                                    </p>
                                    <a href="#contacto" class="action-link"
                                        >Solicitar presupuesto</a
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                    <button
                        class="carousel-control next-btn"
                        id="servicios-next"
                        aria-label="Siguiente"
                    >
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="carousel-indicators" id="servicios-indicators"></div>
            </div>
        </section>

        <section class="herramientas section-padding" id="herramientas">
            <div class="container">
                <h2 class="section-title">
                    <i class="fas fa-tools section-icon" style="color: orange"></i>
                    Herramientas de Vanguardia
                </h2>
                <p class="section-description">
                    Utilizamos tecnología de punta y metodologías innovadoras para ofrecerte
                    resultados que superan tus expectativas.
                </p>
                <div class="herramientas-grid">
                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-search"></i></div>
                        <h3>Diagnóstico Inteligente</h3>
                        <p>
                            Herramientas avanzadas para identificar y solucionar problemas con
                            precisión milimétrica.
                        </p>
                    </div>

                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-lock"></i></div>
                        <h3>Plataformas de Seguridad</h3>
                        <p>
                            Soluciones robustas para proteger tus datos y tu infraestructura
                            digital de amenazas.
                        </p>
                    </div>

                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-cloud"></i></div>
                        <h3>Infraestructura de Red</h3>
                        <p>
                            Tecnologías de red que crecen con tu negocio, garantizando
                            rendimiento y fiabilidad.
                        </p>
                    </div>

                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-microchip"></i></div>
                        <h3>Componentes Premium</h3>
                        <p>
                            Selección de hardware de calidad para asegurar la eficiencia y
                            durabilidad de tus sistemas.
                        </p>
                    </div>

                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-code-branch"></i></div>
                        <h3>Desarrollo Ágil</h3>
                        <p>
                            Metodologías modernas para la creación de software flexible y
                            adaptado a tus necesidades.
                        </p>
                    </div>

                    <div class="herramienta-card">
                        <div class="card-icon"><i class="fas fa-chart-line"></i></div>
                        <h3>Optimización de Sistemas</h3>
                        <p>
                            Software especializado para mejorar el rendimiento y la eficiencia de
                            tus equipos.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal-overlay" id="serviceModal">
            <div class="modal-content">
                <button class="close-modal" id="closeModal">
                    <i class="fas fa-times"></i>
                </button>
                <div class="modal-header">
                    <h3><i class="fab fa-whatsapp" style="color: #25d366"></i> Contactar por WhatsApp</h3>
                    <p>Selecciona el servicio que necesitas y te contactaremos inmediatamente</p>
                </div>
                <div class="services-list container">
                    <div class="service-option" data-service="reparacion">
                        <i class="fas fa-tools"></i>
                        <div class="service-info">
                            <h4>Reparación de Computadoras</h4>
                            <p>Diagnóstico y reparación de hardware y software</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="mantenimiento">
                        <i class="fas fa-laptop"></i>
                        <div class="service-info">
                            <h4>Mantenimiento Preventivo</h4>
                            <p>Limpieza y optimización de equipos</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="redes">
                        <i class="fas fa-network-wired"></i>
                        <div class="service-info">
                            <h4>Instalación de Redes</h4>
                            <p>Configuración de redes cableadas e inalámbricas</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="seguridad">
                        <i class="fas fa-shield-alt"></i>
                        <div class="service-info">
                            <h4>Seguridad Informática</h4>
                            <p>Protección contra virus y amenazas digitales</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="soporte">
                        <i class="fas fa-headset"></i>
                        <div class="service-info">
                            <h4>Soporte Técnico</h4>
                            <p>Asistencia profesional remota y presencial</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="desarrollo">
                        <i class="fas fa-code"></i>
                        <div class="service-info">
                            <h4>Desarrollo de Software</h4>
                            <p>Soluciones personalizadas a medida</p>
                        </div>
                    </div>
                    <div class="service-option" data-service="consultoria">
                        <i class="fas fa-lightbulb"></i>
                        <div class="service-info">
                            <h4>Consultoría Tecnológica</h4>
                            <p>Asesoramiento experto para tu negocio</p>
                        </div>
                    </div>
                </div>
                <button class="whatsapp-button" id="sendWhatsApp" disabled>
                    <i class="fab fa-whatsapp"></i> Contactar por WhatsApp
                </button>
            </div>
        </div>

        <div class="contacto-flotante" id="botonContacto">
            <i class="fab fa-whatsapp"></i>
        </div>

        <footer class="footer" id="contacto">
            <div class="container">
                <div class="footer-content">
                    <div class="footer-section footer-logo">
                        <div class="logo">
                            <i class="fas fa-server" style="color: orange"></i>
                            <span>PROSISTEK PERÚ</span>
                        </div>
                        <p>Soluciones tecnológicas avanzadas para empresas y particulares.</p>
                    </div>

                    <div class="footer-section footer-links">
                        <h3>Enlaces rápidos</h3>
                        <ul>
                            <li><a href="#inicio">Inicio</a></li>
                            <li><a href="#servicios">Servicios</a></li>
                            <li><a href="#herramientas">Herramientas</a></li>
                            <li><a href="#contacto">Contacto</a></li>
                        </ul>
                    </div>

                    <div class="footer-section footer-contact">
                        <h3>Contáctanos</h3>
                        <p><i class="fas fa-map-marker-alt"></i> Calle Ilave N.º 134, Puno</p>
                        <p><i class="fas fa-phone-alt"></i> +51 987 654 321</p>
                        <p><i class="fas fa-envelope"></i> contacto@prosistekperu.com</p>
                    </div>

                    <div class="footer-section footer-social">
                        <h3>Síguenos</h3>
                        <div class="social-icons">
                            <a
                                href="https://www.facebook.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                ><i class="fab fa-facebook-f"></i
                            ></a>
                            <a
                                href="https://www.youtube.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                ><i class="fab fa-youtube"></i
                            ></a>
                            <a
                                href="https://www.tiktok.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                ><i class="fab fa-tiktok"></i
                            ></a>
                            <a
                                href="https://www.instagram.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                ><i class="fab fa-instagram"></i
                            ></a>
                        </div>
                    </div>
                </div>

                <div class="footer-bottom">
                    <p>© 2025 Prosistek Perú - Todos los derechos reservados</p>
                </div>
            </div>
        </footer>
    </main>

    <div class="domain-alert-modal" id="domainAlertModal">
        <div class="domain-alert-content">
            <i class="fas fa-exclamation-triangle icon-warning"></i>
            <h3>¡Atención! Servicio de Dominio por Vencer</h3>
            <p>
                Para garantizar que tu sitio web continúe funcionando sin
                interrupciones, te recordamos que el pago de tu servicio de dominio
                está pendiente. Por favor, contáctanos para renovarlo.
            </p>
            <a href="#contacto" class="action-button">Renovar Dominio Ahora</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mobile Menu
            const menuToggle = document.getElementById('menu-toggle');
            const navMenu = document.getElementById('nav-menu');

            if (menuToggle) {
                menuToggle.addEventListener('click', () => {
                    menuToggle.classList.toggle('active');
                    navMenu.classList.toggle('active');
                });
            }

            // Navigation links - close menu on click
            const navLinks = document.querySelectorAll('.nav-item');
            navLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    navMenu.classList.remove('active');
                    if (menuToggle) menuToggle.classList.remove('active');
                });
            });

            // Services Carousel
            const track = document.querySelector('.carousel-track');
            const cards = document.querySelectorAll('.servicio-card');
            const prev = document.getElementById('servicios-prev');
            const next = document.getElementById('servicios-next');
            const indicators = document.getElementById('servicios-indicators');

            let idx = 0;
            const cardW = cards[0]
                ? cards[0].offsetWidth + parseInt(getComputedStyle(cards[0]).marginRight)
                : 0;

            // Indicators
            cards.forEach((_, i) => {
                const dot = document.createElement('span');
                dot.className = 'indicator-dot' + (i === 0 ? ' active' : '');
                dot.addEventListener('click', () => moveSlide(i));
                indicators?.appendChild(dot);
            });

            function visible() {
                return Math.max(
                    1,
                    Math.floor(document.querySelector('.servicios-carousel').offsetWidth / cardW)
                );
            }

            function update() {
                if (track) {
                    track.style.transform = `translateX(-${idx * cardW}px)`;
                }
                if (prev) prev.disabled = idx === 0;
                if (next) next.disabled = idx >= cards.length - visible();
                document
                    .querySelectorAll('.indicator-dot')
                    .forEach((d, i) => d.classList.toggle('active', i === idx));
            }

            function moveSlide(i) {
                idx = Math.max(0, Math.min(i, cards.length - visible()));
                update();
            }

            prev?.addEventListener('click', () => moveSlide(idx - 1));
            next?.addEventListener('click', () => moveSlide(idx + 1));
            window.addEventListener('resize', update);
            update();

            // "Ver más" detail
            document.querySelectorAll('.ver-mas-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const det = document.getElementById(btn.dataset.target);
                    if (det) {
                        det.classList.toggle('mostrar-detalle');
                        const icon = btn.querySelector('i');
                        if (det.classList.contains('mostrar-detalle')) {
                            icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
                            btn.innerHTML = 'Ver menos <i class="fas fa-chevron-up"></i>';
                        } else {
                            icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
                            btn.innerHTML = 'Ver más <i class="fas fa-chevron-down"></i>';
                        }
                    }
                });
            });

            // WhatsApp modal
            const modal = document.getElementById('serviceModal');
            const openBtn = document.getElementById('botonContacto');
            const closeBtn = document.getElementById('closeModal');
            const options = document.querySelectorAll('.service-option');
            const sendBtn = document.getElementById('sendWhatsApp');
            let selected = null;

            const messages = {
                reparacion: '¡Hola! Necesito ayuda con la *reparación de mi computadora*.',
                mantenimiento: '¡Hola! Estoy interesado en el *mantenimiento preventivo*.',
                redes: '¡Hola! Necesito ayuda con la *instalación de redes*.',
                seguridad: '¡Hola! Estoy preocupado por la *seguridad informática* de mis equipos.',
                soporte: '¡Hola! Necesito *soporte técnico* para resolver algunos problemas.',
                desarrollo: '¡Hola! Estoy interesado en *desarrollo de software personalizado*.',
                consultoria: '¡Hola! Necesito *consultoría tecnológica*.',
            };

            openBtn?.addEventListener('click', () => {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });

            closeBtn?.addEventListener('click', close);
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) close();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal?.classList.contains('active')) close();
            });

            options.forEach((o) =>
                o.addEventListener('click', () => {
                    options.forEach((x) => x.classList.remove('selected'));
                    o.classList.add('selected');
                    selected = o.dataset.service;
                    if (sendBtn) sendBtn.disabled = !selected;
                })
            );

            sendBtn?.addEventListener('click', () => {
                if (selected) {
                    const phone = '51987654321';
                    const url = `https://wa.me/${phone}?text=${encodeURIComponent(
                        messages[selected]
                    )}`;
                    window.open(url, '_blank');
                    close();
                }
            });

            function close() {
                modal?.classList.remove('active');
                document.body.style.overflow = '';
                options.forEach((x) => x.classList.remove('selected'));
                selected = null;
                if (sendBtn) sendBtn.disabled = true;
            }

            // Domain alert logic
            const domainAlertModal = document.getElementById('domainAlertModal');
            const mainContent = document.getElementById('main-content');

            function showDomainAlert() {
                if (domainAlertModal && mainContent) {
                    domainAlertModal.classList.add('active');
                    mainContent.classList.add('blur-overlay');
                    document.body.style.overflow = 'hidden';
                }
            }

            // Show the alert 2 seconds after the page loads
            setTimeout(showDomainAlert, 2000);
        });
    </script>
</body>
</html>