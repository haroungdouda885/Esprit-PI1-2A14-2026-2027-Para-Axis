<!-- Page-specific script ($extraScripts): opens the registration or waitlist form with the chosen event -->
<script>
  (function () {
    var modal = document.getElementById('regModal');
    if (!modal) return;
    var close = function () { modal.classList.remove('open'); };

    document.querySelectorAll('[data-register]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var isFull = btn.dataset.full === '1';
        document.getElementById('regEvent').value = btn.dataset.register;
        document.getElementById('regTitle').textContent = btn.dataset.title;
        document.getElementById('regWhen').textContent = btn.dataset.when;
        document.getElementById('regModalTitle').textContent = isFull ? 'Join the waitlist' : 'Register to an event';
        document.getElementById('regSubmitBtn').textContent = isFull ? 'Confirm waitlist spot ↗' : 'Confirm registration ↗';
        var note = document.getElementById('regWaitNote');
        if (note) note.classList.toggle('hidden', !isFull);
        modal.classList.add('open');
      });
    });
    document.getElementById('regClose').addEventListener('click', close);
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  })();
</script>
