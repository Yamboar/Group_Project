<?php
$waNumber = setting('business_whatsapp');
if (empty($waNumber)) return;
$waLink = whatsappLink();
?>
<a href="<?php echo e($waLink); ?>"
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with us on WhatsApp">
    <i class="fab fa-whatsapp whatsapp-float__icon" aria-hidden="true"></i>
    <span class="whatsapp-float__tooltip">Chat with us on WhatsApp</span>
</a>
