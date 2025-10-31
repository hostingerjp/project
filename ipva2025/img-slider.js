document.addEventListener('DOMContentLoaded', function() {
    const images = document.querySelectorAll('.custom-video');
    let currentIndex = 0;
    const fadeDuration = 1000; 
    const intervalDuration = 3000; 
    const animationDuration = 6000; 
    function resetAnimation(element) {
        element.style.transform = 'translateY(0)';
        element.offsetHeight; 
    }

    function animateVertical(element, index) {
        if (index === 1) { 
            element.animate([
                { transform: 'translateY(0%)' },
                { transform: 'translateY(10%)' },
                { transform: 'translateY(20%)' }
            ], {
                duration: animationDuration,
                iterations: 1
            });
        } else {
            element.animate([
                { transform: 'translateY(0)' },
                { transform: 'translateY(-10%)' },
                { transform: 'translateY(-20%)' }
            ], {
                duration: animationDuration,
                iterations: 1
            });
        }
    }

    function showNextImage() {
        images[currentIndex].classList.remove('active');
        resetAnimation(images[currentIndex]);
        
        currentIndex = (currentIndex + 1) % images.length;

        images[currentIndex].classList.add('active');
        animateVertical(images[currentIndex], currentIndex);
    }

    images[currentIndex].classList.add('active');
    animateVertical(images[currentIndex], currentIndex);

    setInterval(showNextImage, intervalDuration);
});