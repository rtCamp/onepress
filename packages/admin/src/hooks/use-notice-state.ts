/**
 * WordPress dependencies
 */
import { useCallback, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import type { NoticeType } from '../types';

/**
 * Returns a Snackbar notice and its setter. Use `notice.id` as the Snackbar's `key`, so each notice restarts its timer.
 */
const useNoticeState = () => {
	const [ notice, setNoticeState ] = useState<
		( NoticeType & { id: number } ) | null
	>( null );
	const noticeId = useRef( 0 );

	const setNotice = useCallback( ( next: NoticeType | null ) => {
		noticeId.current += 1;
		setNoticeState( next ? { ...next, id: noticeId.current } : null );
	}, [] );

	return [ notice, setNotice ] as const;
};

export default useNoticeState;
