<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/includes/mailer.php';
require_once BASE_PATH . '/models/ContactModel.php';

startSecureSession();

$errors  = [];
$formData = ['name' => '', 'phone' => '', 'email' => '', 'subject' => '', 'message' => ''];
$formEnabled = setting('contact_form_enabled', '1') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $formEnabled) {
    verifyCsrf();

    // Honeypot check
    if (!empty($_POST['website'])) {
        redirect(appUrl('contact.php?sent=1'));
    }

    $ip = getClientIp();
    $contactModel = new ContactModel();

    if ($contactModel->checkRateLimit($ip)) {
        $errors[] = 'Too many messages sent. Please wait a few minutes before trying again.';
    } else {
        $formData['name']    = sanitizeString($_POST['name'] ?? '', 150);
        $formData['phone']   = sanitizeString($_POST['phone'] ?? '', 30);
        $formData['email']   = sanitizeString($_POST['email'] ?? '', 180);
        $formData['subject'] = sanitizeString($_POST['subject'] ?? '', 300);
        $formData['message'] = sanitizeString($_POST['message'] ?? '', 2000);

        if (mb_strlen($formData['name']) < 2 || mb_strlen($formData['name']) > 100) {
            $errors['name'] = 'Please enter your full name (2–100 characters).';
        }
        if (!empty($formData['phone']) && !isValidPhone($formData['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (!empty($formData['email']) && !isValidEmail($formData['email'])) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (mb_strlen($formData['subject']) < 5 || mb_strlen($formData['subject']) > 200) {
            $errors['subject'] = 'Subject must be between 5 and 200 characters.';
        }
        if (mb_strlen($formData['message']) < 10 || mb_strlen($formData['message']) > 2000) {
            $errors['message'] = 'Message must be between 10 and 2000 characters.';
        }

        if (empty($errors)) {
            $contactModel->create([
                'name'       => $formData['name'],
                'phone'      => $formData['phone'] ?: null,
                'email'      => $formData['email'] ?: null,
                'subject'    => $formData['subject'],
                'message'    => $formData['message'],
                'ip_address' => $ip,
            ]);

            // Notify admin
            $adminEmail = setting('admin_email');
            if ($adminEmail) {
                $body = '<h2>New Contact Message</h2>'
                      . '<p><strong>Name:</strong> ' . e($formData['name']) . '</p>'
                      . '<p><strong>Phone:</strong> ' . e($formData['phone']) . '</p>'
                      . '<p><strong>Email:</strong> ' . e($formData['email']) . '</p>'
                      . '<p><strong>Subject:</strong> ' . e($formData['subject']) . '</p>'
                      . '<p><strong>Message:</strong><br>' . nl2br(e($formData['message'])) . '</p>';
                sendEmail($adminEmail, 'New Contact: ' . $formData['subject'], $body, $formData['email'] ?: '');
            }

            setFlash('success', 'Thank you, ' . $formData['name'] . '! Your message has been sent. We will get back to you as soon as possible.');
            redirect(appUrl('contact.php?sent=1'));
        }
    }
}

$pageTitle       = 'Contact Us';
$metaDescription = 'Contact Lawsubel Enterprise in Sampa, Bono Region, Ghana. Call us, WhatsApp us, or send a message online.';
$currentPage     = 'contact';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">Contact Us</div>
            </nav>
            <h1 class="page-banner__title">Contact Us</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Contact information and form">
    <div class="container">
        <?php renderFlash(); ?>
        <?php if (isset($_GET['sent'])): ?>
        <div class="alert alert--success">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            Your message has been sent! We will respond as soon as possible.
        </div>
        <?php endif; ?>

        <div class="contact-layout">

            <!-- Contact Info -->
            <aside aria-label="Contact information">
                <h2 style="font-size:1.3rem; margin-bottom:2rem;">Get In Touch</h2>

                <div class="contact-info__item">
                    <div class="contact-info__icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></div>
                    <div>
                        <div class="contact-info__label">Address</div>
                        <div class="contact-info__value"><?php echo e(setting('business_address', 'Sampa, Bono Region, Ghana')); ?></div>
                    </div>
                </div>

                <?php $phone = setting('business_phone'); ?>
                <div class="contact-info__item">
                    <div class="contact-info__icon"><i class="fas fa-phone" aria-hidden="true"></i></div>
                    <div>
                        <div class="contact-info__label">Phone</div>
                        <div class="contact-info__value">
                            <?php if ($phone): ?>
                            <a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>"><?php echo e($phone); ?></a>
                            <?php else: ?>
                            <span style="color:var(--color-gray-400); font-style:italic; font-size:0.85rem;">Not yet configured — please update in Settings</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php $waNumber = setting('business_whatsapp'); ?>
                <div class="contact-info__item">
                    <div class="contact-info__icon" style="background:#e7fbe9; color:#25d366;">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="contact-info__label">WhatsApp</div>
                        <div class="contact-info__value">
                            <?php if ($waNumber): ?>
                            <a href="<?php echo e(whatsappLink()); ?>" target="_blank" rel="noopener noreferrer">
                                Chat on WhatsApp
                            </a>
                            <?php else: ?>
                            <span style="color:var(--color-gray-400); font-style:italic; font-size:0.85rem;">Not yet configured</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php $email = setting('business_email'); ?>
                <div class="contact-info__item">
                    <div class="contact-info__icon"><i class="fas fa-envelope" aria-hidden="true"></i></div>
                    <div>
                        <div class="contact-info__label">Email</div>
                        <div class="contact-info__value">
                            <?php if ($email): ?>
                            <a href="mailto:<?php echo e($email); ?>"><?php echo e($email); ?></a>
                            <?php else: ?>
                            <span style="color:var(--color-gray-400); font-style:italic; font-size:0.85rem;">Not yet configured</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="contact-info__item">
                    <div class="contact-info__icon"><i class="fas fa-map-marked-alt" aria-hidden="true"></i></div>
                    <div>
                        <div class="contact-info__label">Service Area</div>
                        <div class="contact-info__value" style="font-size:0.875rem;">
                            <?php echo e(setting('service_area', 'Sampa and throughout the Bono Region of Ghana, surrounding regions, and Côte d\'Ivoire')); ?>
                        </div>
                    </div>
                </div>

                <?php if ($waNumber): ?>
                <div style="margin-top:2rem;">
                    <a href="<?php echo e(whatsappLink()); ?>" class="btn btn--whatsapp btn--full" target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Start WhatsApp Chat
                    </a>
                </div>
                <?php endif; ?>
            </aside>

            <!-- Contact Form -->
            <div>
                <h2 style="font-size:1.3rem; margin-bottom:2rem;">Send a Message</h2>

                <?php if (!$formEnabled): ?>
                <div class="alert alert--info">The contact form is currently disabled. Please reach us by phone or WhatsApp.</div>
                <?php else: ?>
                <form id="contact-form"
                      method="POST"
                      action="<?php echo appUrl('contact.php'); ?>"
                      novalidate
                      aria-label="Contact form">
                    <?php echo csrfField(); ?>
                    <!-- Honeypot -->
                    <div class="form-honeypot" aria-hidden="true">
                        <label for="website">Leave this empty</label>
                        <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                    </div>

                    <?php if (!empty($errors) && is_array($errors) && isset($errors[0])): ?>
                    <div class="alert alert--error"><?php echo e($errors[0]); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name" class="form-label">Full Name <span class="form-required" aria-label="required">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               class="form-control<?php echo isset($errors['name']) ? ' input--error' : ''; ?>"
                               value="<?php echo e($formData['name']); ?>"
                               required
                               autocomplete="name"
                               maxlength="100"
                               placeholder="Your full name">
                        <?php if (isset($errors['name'])): ?>
                        <div class="form-error" role="alert"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?php echo e($errors['name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel"
                                   id="phone"
                                   name="phone"
                                   class="form-control<?php echo isset($errors['phone']) ? ' input--error' : ''; ?>"
                                   value="<?php echo e($formData['phone']); ?>"
                                   autocomplete="tel"
                                   maxlength="30"
                                   placeholder="e.g. 0244 000 000">
                            <?php if (isset($errors['phone'])): ?>
                            <div class="form-error" role="alert"><?php echo e($errors['phone']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control<?php echo isset($errors['email']) ? ' input--error' : ''; ?>"
                                   value="<?php echo e($formData['email']); ?>"
                                   autocomplete="email"
                                   maxlength="180"
                                   placeholder="your@email.com">
                            <?php if (isset($errors['email'])): ?>
                            <div class="form-error" role="alert"><?php echo e($errors['email']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subject" class="form-label">Subject <span class="form-required" aria-label="required">*</span></label>
                        <input type="text"
                               id="subject"
                               name="subject"
                               class="form-control<?php echo isset($errors['subject']) ? ' input--error' : ''; ?>"
                               value="<?php echo e($formData['subject']); ?>"
                               required
                               maxlength="200"
                               placeholder="e.g. Borehole drilling inquiry, Bulk rice order...">
                        <?php if (isset($errors['subject'])): ?>
                        <div class="form-error" role="alert"><?php echo e($errors['subject']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="message" class="form-label">Message <span class="form-required" aria-label="required">*</span></label>
                        <textarea id="message"
                                  name="message"
                                  class="form-control<?php echo isset($errors['message']) ? ' input--error' : ''; ?>"
                                  required
                                  rows="6"
                                  maxlength="2000"
                                  placeholder="Tell us about your inquiry, the service or products you need, your location, and any other relevant details..."><?php echo e($formData['message']); ?></textarea>
                        <?php if (isset($errors['message'])): ?>
                        <div class="form-error" role="alert"><?php echo e($errors['message']); ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn--primary btn--lg btn--full">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i> Send Message
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
