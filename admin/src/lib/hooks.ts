import { useQuery } from '@tanstack/react-query';
import { api } from './api';
import type { Page, Schema } from './types';

export const useSchema = () => useQuery({ queryKey: ['schema'], queryFn: () => api<Schema>('/_schema'), staleTime: Infinity });

export const useList = <T,>(resource: string, params: Record<string, string> = {}) => {
  const qs = new URLSearchParams(params).toString();
  return useQuery({ queryKey: [resource, 'list', params], queryFn: () => api<Page<T & { id: number }>>(`/${resource}${qs ? '?' + qs : ''}`) });
};
