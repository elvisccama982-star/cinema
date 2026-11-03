<div class="modal fade cash-ticket-modal" id="cashTicketModal" tabindex="-1" role="dialog" aria-labelledby="cashTicketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg cash-ticket-dialog" role="document">
        <div class="modal-content border-0 rounded-3 shadow cash-ticket-content">
            <div class="modal-header bg-dark text-white cash-ticket-header">
                <h5 class="modal-title" id="cashTicketModalTitle">
                    <i class="fas fa-print mr-2"></i> Vista Previa Ticket
                </h5>
                <button type="button" class="close text-white cash-ticket-close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-0 cash-ticket-frame-wrap">
                <iframe id="cashTicketFrame" title="Ticket de caja" src="about:blank" frameborder="0"></iframe>
            </div>
        </div>
    </div>
</div>

@once
    @push('css')
        <style>
            .cash-ticket-modal .modal-backdrop,
            .modal-backdrop.show {
                opacity: .62;
            }

            .cash-ticket-dialog {
                max-width: 800px;
            }

            .cash-ticket-content {
                overflow: hidden;
            }

            .cash-ticket-header {
                border: 0;
                background: #202428 !important;
                padding: 18px;
            }

            .cash-ticket-header h5 {
                font-weight: 700;
                margin: 0;
            }

            .cash-ticket-close {
                opacity: 1;
                text-shadow: none;
            }

            .cash-ticket-frame-wrap {
                height: 80vh;
                background: #242424;
            }

            .cash-ticket-frame-wrap iframe {
                display: block;
                width: 100%;
                height: 100%;
                border: 0;
                background: #242424;
            }

            @media (max-width: 575px) {
                .cash-ticket-dialog {
                    max-width: calc(100% - 18px);
                    margin: .5rem auto;
                }

                .cash-ticket-frame-wrap iframe {
                    height: 100%;
                }
            }
        </style>
    @endpush

    @push('js')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('cashTicketModal');
                const frame = document.getElementById('cashTicketFrame');

                if (!modal || !frame) {
                    return;
                }

                document.querySelectorAll('[data-cash-ticket-modal]').forEach(function (link) {
                    link.addEventListener('click', function (event) {
                        event.preventDefault();

                        const url = link.getAttribute('href');
                        const pdfUrl = link.dataset.cashTicketPdf || url.replace(/\/$/, '') + '/pdf';

                        frame.setAttribute('src', pdfUrl);
                        $('#cashTicketModal').modal('show');
                    });
                });

                $('#cashTicketModal').on('hidden.bs.modal', function () {
                    frame.setAttribute('src', 'about:blank');
                });
            });
        </script>
    @endpush
@endonce
