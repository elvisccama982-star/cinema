<!-- resources/views/widgets/notifications.blade.php -->
<div id="notification-slider" class="notification-slider">
    <div class="slider-content">
        <h5>Productos con Stock Bajo</h5>
        <ul id="productosStockBajoList">
            <!-- Aquí se agregarán los productos con stock bajo -->
        </ul>
    </div>
</div>

<style>
    /* CSS para el deslizador de notificaciones */
    .notification-slider {
        position: fixed;
        top: 0;
        right: -350px; /* Empezamos fuera de la vista */
        width: 300px;
        height: 30vh;
        background-color: rgb(255, 255, 255);
        box-shadow: -4px 0 20px rgba(0, 0, 0, 0.15);
        transition: right 0.4s ease-in-out;
        z-index: 1000;
        padding: 15px;
        border-top-left-radius: 12px;
        border-bottom-left-radius: 12px;
        overflow-y: auto;
    }

    .notification-slider.open {
        right: 0;
    }

    .slider-content h5 {
        margin-top: 0;
        font-size: 1.5rem;
        color: var(--hp-ink);
        text-align: center;
        padding-bottom: 15px;
        border-bottom: 2px solid #f39c12;
    }

    .slider-content ul {
        list-style-type: none;
        padding: 0;
        margin: 0;
    }

    .slider-content li {
        padding: 15px;
        margin: 10px 0;
        background-color: var(--hp-surface);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        color: var(--hp-ink);
        font-size: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .slider-content li:hover {
        background-color: #f1f1f1;
    }

    .slider-content li .badge {
        background-color: #f39c12;
        color: white;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.9rem;
    }
</style>
