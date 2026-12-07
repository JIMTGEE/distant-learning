<?php
require dirname(__DIR__) . '/src/bootstrap.php';

// Subjects and levels come from the database; fall back to a static list so the page still renders before setup.
try {
    $subjects = Database::all('SELECT slug,name,emoji FROM subjects WHERE is_active=TRUE ORDER BY sort_order');
    $levels   = Database::all('SELECT name FROM levels ORDER BY id');
} catch (Throwable $e) { $subjects = $levels = []; }
if (!$subjects) $subjects = [
    ['slug'=>'french','name'=>'French','emoji'=>'🇫🇷'],['slug'=>'coding','name'=>'Coding','emoji'=>'💻'],
    ['slug'=>'mathematics','name'=>'Mathematics','emoji'=>'🧮'],['slug'=>'science','name'=>'Science','emoji'=>'🔬'],
    ['slug'=>'music','name'=>'Music','emoji'=>'🎵'],['slug'=>'robotics','name'=>'Robotics','emoji'=>'🤖'],
];
if (!$levels) $levels = [['name'=>'Learner'],['name'=>'Explorer'],['name'=>'Scholar'],['name'=>'Innovator'],['name'=>'Master']];

$title = 'Learn anything, together'; $active = 'home'; $pageScript = 'assets/js/home.js';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="hero">
  <div class="hero__pick">
    <h1 class="hero__title">I want to learn <span id="picked-name" class="hero__pick-name"><?= e($subjects[0]['name']) ?></span></h1>
    <p class="lede">Pick a subject. We set up a tutor, lessons, games and people to learn it with.</p>
    <div class="subject-grid" role="radiogroup" aria-label="Choose a subject">
      <?php foreach ($subjects as $i => $s): ?>
        <button type="button" class="subject" role="radio" aria-checked="<?= $i === 0 ? 'true' : 'false' ?>"
                data-slug="<?= e($s['slug']) ?>" data-name="<?= e($s['name']) ?>">
          <span aria-hidden="true"><?= e($s['emoji']) ?></span> <?= e($s['name']) ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <aside class="kit" aria-live="polite">
    <h2 class="kit__title">Your <span id="kit-name"><?= e($subjects[0]['name']) ?></span> starter kit</h2>
    <ul class="kit__list" id="kit-list"></ul>
    <?php $startHref = Auth::check() ? 'learn.php?subject=' : 'register.php?interest='; ?>
    <a class="btn btn--primary btn--lg" id="kit-cta" data-base="<?= e(url($startHref)) ?>"
       href="<?= e(url($startHref . $subjects[0]['slug'])) ?>">Start learning <?= e($subjects[0]['name']) ?></a>
  </aside>
</section>

<section class="band">
  <div class="band__inner three">
    <div><h2>Ask the AI tutor</h2><p>Get an explanation in words that fit you: child level, teen level or adult beginner.</p></div>
    <div><h2>Study with others</h2><p>Join a room for your subject. Video, voice, messages and a shared whiteboard, with moderators on duty.</p></div>
    <div><h2>Play to practise</h2><p>Word builders, math races and science missions turn practice into points.</p></div>
  </div>
</section>

<section class="levels">
  <h2>Grow from Learner to Master</h2>
  <p class="lede">Every lesson, game and challenge earns points. Points unlock levels and badges.</p>
  <ol class="ladder">
    <?php foreach ($levels as $i => $l): ?>
      <li style="--step: <?= $i ?>"><span class="ladder__n">Level <?= $i + 1 ?></span><?= e($l['name']) ?></li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="cta">
  <h2>Discover new skills. Learn with AI. Meet learners worldwide.</h2>
  <div class="cta__row">
    <a class="btn btn--primary btn--lg" href="<?= e(url(Auth::check() ? 'learn.php' : 'register.php')) ?>">Start learning</a>
    <a class="btn btn--light btn--lg" href="<?= e(url('learn.php')) ?>">Explore courses</a>
    <a class="btn btn--light btn--lg" href="<?= e(url('community.php')) ?>">Meet learners</a>
  </div>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
