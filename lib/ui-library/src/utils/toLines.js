/** For a field in which people write one value per line */
export function toLines(text) {
	return (text ?? '')
		.split('\n')
		.map((line) => line.trim())
		.filter(Boolean);
}
