<?php get_header(); ?>
<main>
  <?php bruce_hamm_render_page_hero('gallery'); ?>

  <section class="page-content page-content-wide">
    <?php bruce_hamm_render_optional_intro(); ?>
    <?php bruce_hamm_render_gallery(bruce_hamm_photos('gallery')); ?>
  </section>
</main>
<?php get_footer(); ?>
