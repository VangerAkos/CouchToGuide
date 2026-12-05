const removeImage = (image) => image.remove();

export const initImageFallbacks = () => {
    document.querySelectorAll('img[data-fallback-image]').forEach((image) => {
        if (image.complete && image.naturalWidth === 0) {
            removeImage(image);
            return;
        }

        image.addEventListener('error', () => removeImage(image), { once: true });
    });
};
