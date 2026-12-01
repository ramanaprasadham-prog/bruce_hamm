<?php get_header(); ?>
<main>
  <?php bruce_hamm_render_page_hero('lessons'); ?>

  <section class="page-content page-content-wide">
    <div class="lessons-carousel-wrap">
      <?php bruce_hamm_render_slider(bruce_hamm_photos('lessons'), 'Lessons photo gallery'); ?>
    </div>

    <div class="content-card reveal">
      <?php bruce_hamm_render_lessons_copy(); ?>
      <p>
        <a href="<?php echo esc_url(bruce_hamm_page_url('contact')); ?>" class="btn btn-primary">Inquire About Lessons</a>
      </p>
    </div>
  </section>
</main>
<?php get_footer(); ?>
