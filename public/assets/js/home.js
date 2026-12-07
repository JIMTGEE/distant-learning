(function () {
  var subjects = document.querySelectorAll('.subject');
  var pickedName = document.getElementById('picked-name');
  var kitName = document.getElementById('kit-name');
  var kitList = document.getElementById('kit-list');
  var cta = document.getElementById('kit-cta');
  if (!subjects.length) return;

  function kit(n) {
    return [
      ['🤖', 'AI tutor', 'Ask questions about ' + n + ' and get answers at your level.'],
      ['📚', 'Course path', 'Step-by-step ' + n + ' lessons, quizzes and projects.'],
      ['🎮', 'Games', n + ' games to practise what you learn.'],
      ['👥', 'Study group', 'Meet other people learning ' + n + '.'],
      ['🎥', 'Live classes', n + ' study rooms and live classes.'],
      ['🏆', 'Weekly challenge', 'Earn points and a badge for ' + n + '.']
    ];
  }

  function select(el) {
    var n = el.dataset.name;
    subjects.forEach(function (s) { s.setAttribute('aria-checked', s === el ? 'true' : 'false'); });
    pickedName.textContent = n;
    kitName.textContent = n;
    cta.textContent = 'Start learning ' + n;
    cta.href = cta.dataset.base + encodeURIComponent(el.dataset.slug);
    kitList.innerHTML = '';
    kit(n).forEach(function (k) {
      var li = document.createElement('li');
      var icon = document.createElement('span'); icon.setAttribute('aria-hidden', 'true'); icon.textContent = k[0];
      var box = document.createElement('div');
      var b = document.createElement('strong'); b.textContent = k[1];
      var p = document.createElement('span'); p.textContent = k[2];
      box.appendChild(b); box.appendChild(p); li.appendChild(icon); li.appendChild(box);
      kitList.appendChild(li);
    });
  }

  subjects.forEach(function (el) { el.addEventListener('click', function () { select(el); }); });
  select(subjects[0]);
})();
