/**
 * Registers the Juntavio Events block.
 *
 * This is a dynamic block: the markup is produced server-side by render.php, so
 * `save` returns null and there is no serialized markup in post content.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
import { registerBlockType } from '@wordpress/blocks';
import Edit from './edit';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
