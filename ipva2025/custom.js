
  (function ($) {
  
  "use strict";

    // MENU
    $('.navbar-collapse a').on('click',function(){
      $(".navbar-collapse").collapse('hide');
    });
    
    // CUSTOM LINK
    $('.smoothscroll').click(function(){
      var el = $(this).attr('href');
      var elWrapped = $(el);
      var header_height = $('.navbar').height();
  
      scrollToDiv(elWrapped,header_height);
      return false;
  
      function scrollToDiv(element,navheight){
        var offset = element.offset();
        var offsetTop = offset.top;
        var totalScroll = offsetTop-navheight;
  
        $('body,html').animate({
        scrollTop: totalScroll
        }, 300);
      }
    });
  })(window.jQuery);

function showTooltip(button) {
  const tooltip = button.nextElementSibling; // Obtém o próximo elemento (tooltip)
  const rect = button.getBoundingClientRect(); // Posição do botão na tela
  tooltip.style.top = `${rect.bottom + window.scrollY + 10}px`; // Abaixo do botão com margem
  tooltip.style.left = `${rect.left + rect.width / 2}px`; // Centralizado
  tooltip.style.transform = "translateX(-50%)"; // Ajuste central
  tooltip.style.visibility = "visible";
  tooltip.style.opacity = "1";
}

function hideTooltip(button) {
  const tooltip = button.nextElementSibling;
  tooltip.style.visibility = "hidden";
  tooltip.style.opacity = "0";
}
  