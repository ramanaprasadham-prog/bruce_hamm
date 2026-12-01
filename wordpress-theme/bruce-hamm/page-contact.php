<?php get_header(); ?>
<main>
  <?php bruce_hamm_render_page_hero('contact'); ?>

  <section class="page-content">
    <?php bruce_hamm_render_optional_intro(); ?>
    <div class="content-card reveal">
      <form class="contact-form" action="<?php echo esc_url(bruce_hamm_formspree_endpoint()); ?>" method="POST">
        <input type="hidden" name="_subject" value="New contact form message — brucehamm.com">
        <div class="form-group">
          <label for="name">Your Name</label>
          <input type="text" id="name" name="name" required autocomplete="name">
        </div>
        <div class="form-group">
          <label for="email">Your Email</label>
          <input type="email" id="email" name="email" required autocomplete="email">
        </div>
        <div class="form-group">
          <label for="message">Your Message</label>
          <textarea id="message" name="message" required></textarea>
        </div>
        <label class="form-honeypot" aria-hidden="true">
          Do not fill this out
          <input type="text" name="_gotcha" tabindex="-1" autocomplete="off" value="">
        </label>
        <p class="form-status" hidden role="status" aria-live="polite"></p>
        <button type="submit" class="btn btn-primary">Send Message</button>
      </form>
    </div>
  </section>
</main>
<?php get_footer(); ?>
