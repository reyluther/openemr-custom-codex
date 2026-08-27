(() => {
  'use strict';

  const script = document.currentScript;
  const endpoint = script?.dataset.endpoint;
  const callingList = document.getElementById('calling-list');
  const queueList = document.getElementById('queue-list');
  const status = document.getElementById('connection-status');
  const button = document.getElementById('enable-chime');
  const clock = document.getElementById('clock');
  let audioContext = null;
  let initialized = false;
  let knownCalls = new Set();

  const patientCard = (patient, prominent = false) => {
    const card = document.createElement('article');
    card.className = prominent ? 'patient-card prominent' : 'patient-card';
    const identity = document.createElement('strong');
    identity.textContent = `${patient.initials} · PID ${patient.pid}`;
    const state = document.createElement('span');
    state.textContent = patient.status;
    card.append(identity, state);
    return card;
  };

  const empty = (message) => {
    const node = document.createElement('p');
    node.className = 'empty';
    node.textContent = message;
    return node;
  };

  const chime = () => {
    if (!audioContext || audioContext.state !== 'running') return;
    const start = audioContext.currentTime;
    [659.25, 880].forEach((frequency, index) => {
      const oscillator = audioContext.createOscillator();
      const gain = audioContext.createGain();
      const at = start + index * 0.24;
      oscillator.frequency.value = frequency;
      oscillator.type = 'sine';
      gain.gain.setValueAtTime(0.0001, at);
      gain.gain.exponentialRampToValueAtTime(0.32, at + 0.025);
      gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.32);
      oscillator.connect(gain).connect(audioContext.destination);
      oscillator.start(at);
      oscillator.stop(at + 0.34);
    });
  };

  const render = (patients) => {
    const called = patients.filter((patient) => patient.called);
    const queued = patients.filter((patient) => !patient.called);
    callingList.replaceChildren(...(called.length ? called.map((patient) => patientCard(patient, true)) : [empty('Please wait for your number.') ]));
    queueList.replaceChildren(...(queued.length ? queued.map((patient) => patientCard(patient)) : [empty('No other patients are waiting.') ]));

    const currentCalls = new Set(called.map((patient) => patient.call_token).filter(Boolean));
    if (initialized && [...currentCalls].some((token) => !knownCalls.has(token))) chime();
    knownCalls = currentCalls;
    initialized = true;
  };

  const refresh = async () => {
    try {
      const response = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const snapshot = await response.json();
      render(Array.isArray(snapshot.patients) ? snapshot.patients : []);
      status.textContent = 'Queue is live';
      status.className = 'online';
    } catch (_) {
      status.textContent = 'Reconnecting…';
      status.className = 'offline';
    }
  };

  button.addEventListener('click', async () => {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) {
      button.textContent = 'Chime unavailable';
      button.disabled = true;
      return;
    }
    audioContext ||= new AudioContext();
    await audioContext.resume();
    chime();
    button.textContent = 'Chime Enabled';
    button.classList.add('enabled');
  });

  const updateClock = () => { clock.textContent = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); };
  updateClock();
  setInterval(updateClock, 1000);
  refresh();
  setInterval(refresh, 3000);
})();
