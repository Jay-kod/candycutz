export function splitHeroHeadline(title) {
  const normalizedTitle = String(title || '').replace(/\s*\n\s*/g, ' ').trim();
  const sentenceBreak = normalizedTitle.match(/^(.+?[.!?])\s+(.+)$/);
  if (sentenceBreak) return [sentenceBreak[1], sentenceBreak[2]];

  const words = normalizedTitle.split(/\s+/).filter(Boolean);
  if (words.length < 2) return [normalizedTitle, ''];

  const midpoint = Math.ceil(words.length / 2);
  return [words.slice(0, midpoint).join(' '), words.slice(midpoint).join(' ')];
}
