<?php get_header(); ?>
<?php $home = bruce_hamm_default_home_fields(); ?>
<main>
  <section class="hero hero-home">
    <div class="hero-upper">
      <div class="hero-carousel-wrap">
        <?php bruce_hamm_render_slider(bruce_hamm_photos('home'), 'Homepage photo gallery'); ?>
      </div>

      <div class="hero-main reveal">
        <div class="hero-main-row">
          <div class="hero-panel hero-panel-content">
            <div class="hero-content">
              <p class="eyebrow reveal"><?php echo esc_html(bruce_hamm_home_field('hero_eyebrow', $home['hero_eyebrow'])); ?></p>
              <h1 class="hero-title reveal">
                <span class="title-line"><?php echo esc_html(bruce_hamm_home_field('hero_title_1', $home['hero_title_1'])); ?></span>
                <span class="title-line accent"><?php echo esc_html(bruce_hamm_home_field('hero_title_2', $home['hero_title_2'])); ?></span>
              </h1>
              <?php bruce_hamm_render_home_lead(); ?>
              <div class="hero-actions reveal">
                <a href="<?php echo esc_url(bruce_hamm_page_url('biography')); ?>" class="btn btn-primary">Explore Biography</a>
                <a href="<?php echo esc_url(bruce_hamm_page_url('lessons')); ?>" class="btn btn-ghost">Book a Lesson</a>
              </div>
            </div>
          </div>

          <div class="hero-panel hero-panel-stats">
            <div class="stat-card reveal">
              <span class="stat-value"><?php echo esc_html(bruce_hamm_home_field('hero_stat_1_value', $home['hero_stat_1_value'])); ?></span>
              <span class="stat-label"><?php echo esc_html(bruce_hamm_home_field('hero_stat_1_label', $home['hero_stat_1_label'])); ?></span>
            </div>
            <div class="stat-card reveal">
              <span class="stat-value"><?php echo esc_html(bruce_hamm_home_field('hero_stat_2_value', $home['hero_stat_2_value'])); ?></span>
              <span class="stat-label"><?php echo esc_html(bruce_hamm_home_field('hero_stat_2_label', $home['hero_stat_2_label'])); ?></span>
            </div>
            <div class="stat-card reveal">
              <span class="stat-value"><?php echo esc_html(bruce_hamm_home_field('hero_stat_3_value', $home['hero_stat_3_value'])); ?></span>
              <span class="stat-label"><?php echo esc_html(bruce_hamm_home_field('hero_stat_3_label', $home['hero_stat_3_label'])); ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
