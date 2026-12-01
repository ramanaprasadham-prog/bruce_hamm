<?php get_header(); ?>
<main>
  <?php bruce_hamm_render_page_hero('events'); ?>

  <section class="page-content page-content-wide">
    <?php bruce_hamm_render_optional_intro(); ?>
    <div class="events-section reveal">
      <h2 class="events-section-title">Upcoming Events</h2>
      <div id="events-upcoming" aria-live="polite">
        <?php
        $upcoming = bruce_hamm_get_events(true);
        if ($upcoming) :
            echo '<ul class="event-list">';
            foreach ($upcoming as $event) {
                echo bruce_hamm_render_event_card($event);
            }
            echo '</ul>';
        else :
            ?>
          <div class="events-empty">
            <p>Coming soon. New concert dates and appearances will be posted here.</p>
            <p>For booking inquiries, please <a href="<?php echo esc_url(bruce_hamm_page_url('contact')); ?>">get in touch</a>.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="events-section reveal">
      <h2 class="events-section-title">Past Events</h2>
      <div id="events-past" aria-live="polite">
        <?php
        $past = bruce_hamm_get_events(false);
        if ($past) :
            echo '<ul class="event-list">';
            foreach ($past as $event) {
                echo bruce_hamm_render_event_card($event);
            }
            echo '</ul>';
        else :
            ?>
          <div class="events-empty"><p>No past events listed yet.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
