import type { SVGAttributes } from 'react';

/**
 * The brand mark: Blob, as a lump of earth with a sprout, on a 12×12 grid.
 *
 * It replaces the starter kit's Laravel mark. Drawn as cells in the same idiom
 * as the companion's record glyphs — `#` lit, `.` empty, written as the picture
 * it is — so the one character the app has is also what it is recognised by in
 * a browser tab. The eyes are holes rather than a second colour: the mark is
 * drawn with `fill-current` on a clay square and has to survive as a single
 * colour at 18px.
 *
 * `public/favicon.svg` and the raster icons beside it are drawn from this grid
 * too; a test holds the SVG to it.
 */
export const BRAND_MARK = [
    '........###.',
    '.......####.',
    '......###...',
    '.....#......',
    '...######...',
    '..########..',
    '.##########.',
    '.##.####.##.',
    '.##.####.##.',
    '############',
    '############',
    '.##########.',
] as const;

/** The grid as one path: a rectangle for each horizontal run of lit cells. */
export function brandMarkPath(): string {
    return BRAND_MARK.flatMap((row, y) =>
        [...row.matchAll(/#+/g)].map(
            (run) => `M${run.index} ${y}h${run[0].length}v1h-${run[0].length}z`,
        ),
    ).join('');
}

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 12 12"
            shapeRendering="crispEdges"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path d={brandMarkPath()} />
        </svg>
    );
}
