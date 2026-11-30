import html2canvas from 'html2canvas';

const button = document.getElementById('download-invoice-png');
const invoice = document.getElementById('invoice-paper');
const status = document.getElementById('invoice-png-status');

if (button && invoice && status) {
    button.addEventListener('click', async () => {
        const originalLabel = button.innerHTML;
        button.disabled = true;
        button.textContent = 'Preparing PNG...';
        status.textContent = '';

        try {
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }

            const images = Array.from(invoice.querySelectorAll('img'));
            await Promise.all(images.map((image) => {
                if (image.complete) {
                    return image.naturalWidth > 0
                        ? Promise.resolve()
                        : Promise.reject(new Error('An invoice image could not be loaded.'));
                }

                return new Promise((resolve, reject) => {
                    image.addEventListener('load', resolve, { once: true });
                    image.addEventListener('error', () => reject(new Error('An invoice image could not be loaded.')), { once: true });
                });
            }));

            const canvas = await html2canvas(invoice, {
                backgroundColor: '#ffffff',
                scale: 2,
                useCORS: true,
                logging: false,
            });

            const imageBlob = await new Promise((resolve, reject) => {
                canvas.toBlob((blob) => {
                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error('The invoice image could not be created.'));
                    }
                }, 'image/png');
            });

            const imageUrl = URL.createObjectURL(imageBlob);
            const downloadLink = document.createElement('a');
            downloadLink.href = imageUrl;
            downloadLink.download = button.dataset.filename;
            document.body.appendChild(downloadLink);
            downloadLink.click();
            downloadLink.remove();
            window.setTimeout(() => URL.revokeObjectURL(imageUrl), 1000);
            status.textContent = 'Invoice PNG downloaded.';
        } catch (error) {
            console.error('Invoice PNG export failed.', error);
            status.textContent = 'Could not create the PNG. Please try Print Invoice instead.';
        } finally {
            button.disabled = false;
            button.innerHTML = originalLabel;
        }
    });
}
