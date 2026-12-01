<?php get_header(); ?>
<main>
  <?php bruce_hamm_render_page_hero('biography'); ?>

  <section class="bio-layout">
    <article class="bio-narrative">
      <?php bruce_hamm_render_biography(); ?>
    </article>

    <aside class="bio-sidebar">
      <?php bruce_hamm_render_bio_photos(bruce_hamm_photos('biography')); ?>
      <?php bruce_hamm_render_highlights(); ?>
    </aside>
  </section>

  <section class="cta-band">
    <div class="cta-band-inner reveal">
      <h2>Experience the music live</h2>
      <p>Explore upcoming events or inquire about private lessons.</p>
      <div class="hero-actions">
        <a href="<?php echo esc_url(bruce_hamm_page_url('events')); ?>" class="btn btn-primary">View Events</a>
        <a href="<?php echo esc_url(bruce_hamm_page_url('lessons')); ?>" class="btn btn-ghost">Learn Sarod and Sitar</a>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
