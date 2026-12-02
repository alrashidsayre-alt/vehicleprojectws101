    </main>
    <footer class="site-footer">
        <p>Musang Car Repair Shop &middot; AutoTrack &middot; WS101 Final Project</p>
    </footer>

    <div class="lightbox" id="lightbox" hidden>
        <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Close photo"><?= icon('close', 22) ?></button>
        <figure class="lightbox-figure">
            <img id="lightbox-image" src="" alt="">
            <figcaption id="lightbox-caption"></figcaption>
        </figure>
    </div>

    <script>
        document.querySelectorAll('form[method="post"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                setTimeout(function () {
                    form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                        button.disabled = true;
                        button.classList.add('is-busy');
                    });
                }, 0);
            });
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                document.querySelectorAll('button.is-busy').forEach(function (button) {
                    button.disabled = false;
                    button.classList.remove('is-busy');
                });
            }
        });

        (function () {
            var lightbox = document.getElementById('lightbox');
            var image = document.getElementById('lightbox-image');
            var caption = document.getElementById('lightbox-caption');
            var closeButton = document.getElementById('lightbox-close');
            var lastTrigger = null;

            function openLightbox(trigger) {
                lastTrigger = trigger;
                image.src = trigger.dataset.full;
                image.alt = trigger.dataset.caption;
                caption.textContent = trigger.dataset.caption;
                lightbox.hidden = false;
                document.body.classList.add('no-scroll');
                closeButton.focus();
            }

            function closeLightbox() {
                lightbox.hidden = true;
                image.src = '';
                document.body.classList.remove('no-scroll');

                if (lastTrigger) {
                    lastTrigger.focus();
                }
            }

            document.querySelectorAll('[data-lightbox]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    openLightbox(trigger);
                });
            });

            closeButton.addEventListener('click', closeLightbox);

            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) {
                    closeLightbox();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !lightbox.hidden) {
                    closeLightbox();
                }
            });
        })();
    </script>
</body>
</html>