const supportsPointerMotion = () => (
  typeof window !== 'undefined' &&
  typeof window.matchMedia === 'function' &&
  window.matchMedia('(hover: hover) and (pointer: fine)').matches
);

const prefersReducedMotion = () => (
  typeof window !== 'undefined' &&
  typeof window.matchMedia === 'function' &&
  window.matchMedia('(prefers-reduced-motion: reduce)').matches
);

const createDirective = (setup) => {
  const cleanups = new WeakMap();

  const bind = (element, binding) => {
    cleanups.get(element)?.();
    cleanups.delete(element);
    const cleanup = setup(element, binding.value);
    if (cleanup) cleanups.set(element, cleanup);
  };

  return {
    mounted: bind,
    updated(element, binding) {
      if (
        binding.value === binding.oldValue &&
        (binding.value === null || typeof binding.value !== 'object')
      ) return;
      bind(element, binding);
    },
    unmounted(element) {
      cleanups.get(element)?.();
      cleanups.delete(element);
    },
  };
};

const magneticSetup = (element, value) => {
  if (value === false || !supportsPointerMotion() || prefersReducedMotion()) return undefined;

  const options = typeof value === 'object' && value !== null ? value : {};
  const radius = Math.max(1, Number(options.radius) || 80);
  const configuredMaxX = Number(options.maxX);
  const configuredMaxY = Number(options.maxY);
  const maxX = Number.isFinite(configuredMaxX) ? Math.max(0, configuredMaxX) : 24;
  const maxY = Number.isFinite(configuredMaxY) ? Math.max(0, configuredMaxY) : 10;
  let frameId = null;
  let pointer = null;
  element.classList.add('motion-magnetic');

  const setOffset = (x, y) => {
    element.style.setProperty('--motion-magnetic-x', `${x}px`);
    element.style.setProperty('--motion-magnetic-y', `${y}px`);
  };

  const reset = () => {
    pointer = null;
    if (frameId !== null) {
      window.cancelAnimationFrame?.(frameId);
      frameId = null;
    }
    element.classList.remove('motion-magnetic-active');
    setOffset(0, 0);
  };

  const update = () => {
    frameId = null;
    if (!pointer || prefersReducedMotion() || !supportsPointerMotion()) {
      reset();
      return;
    }
    const rect = element.getBoundingClientRect();
    const translated = window.getComputedStyle(element).translate.split(/\s+/);
    const translatedX = Number.parseFloat(translated[0]) || 0;
    const translatedY = Number.parseFloat(translated[1]) || 0;
    const dx = pointer.x - (rect.left + rect.width / 2 - translatedX);
    const dy = pointer.y - (rect.top + rect.height / 2 - translatedY);
    const distance = Math.hypot(dx, dy);
    if (distance >= radius) {
      element.classList.remove('motion-magnetic-active');
      setOffset(0, 0);
      return;
    }
    const strength = 1 - distance / radius;
    element.classList.add('motion-magnetic-active');
    setOffset(
      Math.max(-maxX, Math.min(maxX, dx * strength)),
      Math.max(-maxY, Math.min(maxY, dy * strength))
    );
  };

  const onPointerMove = (event) => {
    if (event.pointerType === 'touch' || prefersReducedMotion() || !supportsPointerMotion()) {
      reset();
      return;
    }
    pointer = { x: event.clientX, y: event.clientY };
    if (frameId === null && typeof window.requestAnimationFrame === 'function') {
      frameId = window.requestAnimationFrame(update);
    }
  };
  const onPreferenceChange = () => {
    if (prefersReducedMotion() || !supportsPointerMotion()) reset();
  };
  const hoverQuery = window.matchMedia('(hover: hover) and (pointer: fine)');
  const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

  window.addEventListener('pointermove', onPointerMove, { passive: true });
  window.addEventListener('blur', reset);
  hoverQuery.addEventListener?.('change', onPreferenceChange);
  motionQuery.addEventListener?.('change', onPreferenceChange);

  return () => {
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('blur', reset);
    hoverQuery.removeEventListener?.('change', onPreferenceChange);
    motionQuery.removeEventListener?.('change', onPreferenceChange);
    reset();
    element.classList.remove('motion-magnetic');
    element.style.removeProperty('--motion-magnetic-x');
    element.style.removeProperty('--motion-magnetic-y');
  };
};

const pointerSetup = (element, value, updatePointer) => {
  if (value === false || !supportsPointerMotion() || prefersReducedMotion()) return undefined;

  let frameId = null;
  let pointer = null;
  const reset = () => {
    pointer = null;
    if (frameId !== null) {
      window.cancelAnimationFrame?.(frameId);
      frameId = null;
    }
    updatePointer(null);
  };

  const update = () => {
    frameId = null;
    if (!pointer || prefersReducedMotion() || !supportsPointerMotion()) {
      reset();
      return;
    }
    updatePointer(pointer);
  };

  const onPointerMove = (event) => {
    if (event.pointerType === 'touch' || prefersReducedMotion() || !supportsPointerMotion()) {
      reset();
      return;
    }
    pointer = { x: event.clientX, y: event.clientY };
    if (frameId === null && typeof window.requestAnimationFrame === 'function') {
      frameId = window.requestAnimationFrame(update);
    }
  };
  const onPreferenceChange = () => {
    if (prefersReducedMotion() || !supportsPointerMotion()) reset();
  };
  const hoverQuery = window.matchMedia('(hover: hover) and (pointer: fine)');
  const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

  element.addEventListener('pointermove', onPointerMove, { passive: true });
  element.addEventListener('pointerleave', reset, { passive: true });
  hoverQuery.addEventListener?.('change', onPreferenceChange);
  motionQuery.addEventListener?.('change', onPreferenceChange);

  return () => {
    element.removeEventListener('pointermove', onPointerMove);
    element.removeEventListener('pointerleave', reset);
    hoverQuery.removeEventListener?.('change', onPreferenceChange);
    motionQuery.removeEventListener?.('change', onPreferenceChange);
    reset();
  };
};

export const vMagnetic = createDirective(magneticSetup);

export const vSpotlight = createDirective((element, value) => {
  const cleanup = pointerSetup(element, value, (pointer) => {
    if (!pointer) {
      element.classList.remove('motion-spotlight-active');
      element.style.removeProperty('--mx');
      element.style.removeProperty('--my');
      return;
    }
    const rect = element.getBoundingClientRect();
    element.style.setProperty('--mx', `${pointer.x - rect.left}px`);
    element.style.setProperty('--my', `${pointer.y - rect.top}px`);
    element.classList.add('motion-spotlight-active');
  });
  if (!cleanup) return undefined;
  element.classList.add('motion-spotlight');
  return () => {
    cleanup();
    element.classList.remove('motion-spotlight');
  };
});

export const vTilt = createDirective((element, value) => {
  const options = typeof value === 'object' && value !== null ? value : {};
  const maxX = Math.max(0, Number(options.maxX) || 5);
  const maxY = Math.max(0, Number(options.maxY) || 3);

  const cleanup = pointerSetup(element, value, (pointer) => {
    if (!pointer) {
      element.classList.remove('motion-tilt-active');
      element.style.removeProperty('--motion-tilt-x');
      element.style.removeProperty('--motion-tilt-y');
      return;
    }
    const rect = element.getBoundingClientRect();
    const x = (pointer.x - rect.left) / Math.max(rect.width, 1);
    const y = (pointer.y - rect.top) / Math.max(rect.height, 1);
    element.style.setProperty('--motion-tilt-x', `${((0.5 - y) * 2 * maxX).toFixed(2)}deg`);
    element.style.setProperty('--motion-tilt-y', `${((x - 0.5) * 2 * maxY).toFixed(2)}deg`);
    element.classList.add('motion-tilt-active');
  });
  if (!cleanup) return undefined;
  element.classList.add('motion-tilt');
  return () => {
    cleanup();
    element.classList.remove('motion-tilt');
    element.style.removeProperty('--motion-tilt-x');
    element.style.removeProperty('--motion-tilt-y');
  };
});
