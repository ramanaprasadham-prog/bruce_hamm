<?php get_header(); ?>
<main>
  <?php if (have_posts()) : ?>
    <?php while (have_posts()) : the_post(); ?>
      <?php
      $eyebrow = 'Live Performances';
      $events_page = get_page_by_path('events');
      if ($events_page) {
          $eyebrow = bruce_hamm_meta_or_default($events_page->ID, 'page_eyebrow', $eyebrow);
      }
      ?>
      <section class="page-hero">
        <div class="page-hero-inner">
          <?php if ($eyebrow !== '') : ?>
            <p class="eyebrow reveal"><?php echo esc_html($eyebrow); ?></p>
          <?php endif; ?>
          <h1 class="page-title reveal"><?php the_title(); ?></h1>
        </div>
      </section>
      <section class="page-content page-content-wide">
        <ul class="event-list event-list-single">
          <?php echo bruce_hamm_render_event_card(get_post(), false); ?>
        </ul>
        <p class="event-back"><a href="<?php echo esc_url(bruce_hamm_page_url('events')); ?>">All events</a></p>
      </section>
    <?php endwhile; ?>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
