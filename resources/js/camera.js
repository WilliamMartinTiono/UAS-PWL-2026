/** Start the rear camera when there is one. Resolves to a function that stops it. */
export const startCamera = async (video) => {
    const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
    });
    video.srcObject = stream;
    await video.play();

    return () => {
        stream.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
    };
};
