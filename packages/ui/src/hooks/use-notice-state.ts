/**
 * WordPress dependencies
 */
import { useCallback, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import type { NoticeType } from '../types';

/**
 * The notice a screen shows in its Snackbar, and a stable setter for it.
 *
 * Each notice the setter receives gets a new `id`. Pass it as the Snackbar's `key` so a new notice remounts the
 * Snackbar, which restarts its timer, even when the message is the same. `null` clears the notice.
 */
const useNoticeState = () => {
	const [ notice, setNoticeState ] = useState< NoticeType | null >( null );
	const noticeId = useRef( 0 );

	const setNotice = useCallback( ( next: NoticeType | null ) => {
		noticeId.current += 1;
		setNoticeState( next ? { ...next, id: noticeId.current } : null );
	}, [] );

	return [ notice, setNotice ] as const;
};

export default useNoticeState;
