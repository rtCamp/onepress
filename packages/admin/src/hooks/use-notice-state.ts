/**
 * WordPress dependencies
 */
import { useCallback, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import type { NoticeType } from '../types';

/**
 * A screen's Snackbar notice. Each notice gets a new `id` for the Snackbar's `key`, so the Snackbar remounts and its
 * timer restarts, even when the same message comes again.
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
