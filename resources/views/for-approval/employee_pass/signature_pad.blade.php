<dialog id="ep-signature-pad" class="ep-pad" aria-label="Signature">
    @if ($savedSignature)
        <div class="ep-saved-signature">
            <img src="{{ asset($savedSignature) }}" alt="Your saved employee signature">
            <button type="button" class="btn btn-primary btn-sm" data-use-saved>Use saved signature</button>
        </div>
        <p class="ep-pad-divider">Or draw a new signature</p>
    @else
        <p class="mb-3">Sign below with your mouse, finger, or pen.</p>
    @endif
    <canvas width="900" height="360" aria-label="Draw your signature"></canvas>
    <div class="d-flex align-items-center mt-3">
        <button type="button" class="btn btn-link btn-sm pl-0 mr-auto" data-clear>Clear</button>
        <button type="button" class="btn btn-outline-secondary btn-sm mr-2" data-cancel>Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" data-apply disabled>{{ $savedSignature ? 'Use drawing' : 'Submit' }}</button>
    </div>
</dialog>
<script>
    (function () {
        const pad = document.getElementById('ep-signature-pad');
        const canvas = pad.querySelector('canvas');
        const pen = canvas.getContext('2d');
        const apply = pad.querySelector('[data-apply]');
        const useSaved = pad.querySelector('[data-use-saved]');
        const savedPreview = pad.querySelector('.ep-saved-signature img');
        let pointer = null;
        let left, right, top, bottom;

        pen.lineWidth = 6;
        pen.lineCap = 'round';
        pen.strokeStyle = '#14213d';

        function clearPad() {
            pointer = null;
            left = canvas.width;
            top = canvas.height;
            right = bottom = 0;
            pen.clearRect(0, 0, canvas.width, canvas.height);
            apply.disabled = true;
        }

        function point(event) {
            const box = canvas.getBoundingClientRect();
            const x = Math.max(0, Math.min(canvas.width, (event.clientX - box.left) * canvas.width / box.width));
            const y = Math.max(0, Math.min(canvas.height, (event.clientY - box.top) * canvas.height / box.height));
            left = Math.min(left, x);
            right = Math.max(right, x);
            top = Math.min(top, y);
            bottom = Math.max(bottom, y);
            return [x, y];
        }

        // Center the strokes in the printable area without stretching the handwriting.
        function signaturePng() {
            const output = canvas.cloneNode();
            const context = output.getContext('2d');
            const scale = Math.min(3, (canvas.width - 36) / (right - left), (canvas.height - 36) / (bottom - top));
            context.translate(canvas.width / 2, canvas.height / 2);
            context.scale(scale, scale);
            context.drawImage(canvas, -(left + right) / 2, -(top + bottom) / 2);
            return output.toDataURL('image/png');
        }

        canvas.addEventListener('pointerdown', function (event) {
            if (pointer !== null || event.button !== 0) return;
            pointer = event.pointerId;
            canvas.setPointerCapture(pointer);
            pen.beginPath();
            pen.moveTo(...point(event));
        });
        canvas.addEventListener('pointermove', function (event) {
            if (event.pointerId !== pointer) return;
            const [x, y] = point(event);
            pen.lineTo(x, y);
            pen.stroke();
            pen.beginPath();
            pen.moveTo(x, y);
            apply.disabled = false;
        });
        canvas.addEventListener('lostpointercapture', function () { pointer = null; });

        document.querySelectorAll('.ep-sign-here').forEach(function (button) {
            const modal = button.closest('.ep-modal');
            const container = modal || button.form;
            const submit = container.querySelector('button[type="submit"]');
            const needsSignature = submit.disabled;
            const preview = button.querySelector('img');
            const signer = container.querySelector('.ep-signer-name');
            const instructions = container.querySelector('.ep-sign-instructions');
            const ready = container.querySelector('.ep-sign-ready');

            function showSignature(drawing, fromProfile = false) {
                const source = fromProfile ? savedPreview.src : drawing;
                // A saved selection clears any earlier drawing for this pass.
                container.querySelector('[name="signature"]').value = drawing;
                if (source) preview.src = source;
                else preview.removeAttribute('src');
                preview.hidden = !source;
                if (signer) signer.hidden = !source;
                button.querySelector('span').hidden = !!source;
                if (instructions) instructions.hidden = !!source;
                if (ready) ready.hidden = !source;
                submit.disabled = needsSignature && !source;
            }

            button.addEventListener('click', function () {
                // Keep focus inside the open Bootstrap review while the pad is in use.
                if (modal) modal.appendChild(pad);
                pad.setAttribute('aria-label', button.dataset.signer + ' signature');
                if (useSaved) {
                    useSaved.onclick = function () {
                        showSignature('', true);
                        pad.close();
                    };
                }
                apply.onclick = function () {
                    showSignature(signaturePng());
                    pad.close();
                };
                clearPad();
                pad.showModal();
            });
            if (modal) {
                $(modal).on('hidden.bs.modal', function () { showSignature(''); });
            }
        });

        pad.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') event.stopPropagation();
        });
        pad.querySelector('[data-clear]').addEventListener('click', clearPad);
        pad.querySelector('[data-cancel]').addEventListener('click', function () { pad.close(); });
    })();
</script>
