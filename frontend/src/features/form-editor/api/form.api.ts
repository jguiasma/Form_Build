import api from "../../../shared/api/api";
import type { FormSchema, FormType } from "../types/form-builder.types";

export type CreateFormPayload = {
  title: string;
  description?: string;
  form_type_id: number | string;
};

export type GenerateFormPayload = { //  front doit envoyer un objet avec un prompt
  prompt: string;
  current_schema?: FormSchema; //If current_schema exists, it must have the shape of FormSchema.

};

export type FormsQueryParams = {
  search?: string;
  status?: string;
  form_type_id?: string | number;
  page?: number;
};

export type FormsListResponse = {
  data: any[];
  total: number;
  current_page: number;
  last_page: number;
};

export const formApi = {
  getFieldTypes: async (): Promise<FormType[]> => {
    const { data } = await api.get("/form-types");
    return data;
  },

  getForm: async (id: string | number): Promise<FormSchema> => {
    const { data } = await api.get(`/admin/forms/${id}`);
    return data.data ?? data;
  },

  createForm: async (formData: CreateFormPayload): Promise<FormSchema> => {
    const { data } = await api.post("/admin/forms", formData);
    return data.data ?? data;
  },

  updateFormSchema: async (id: string | number, schema: FormSchema): Promise<FormSchema> => {
    const { data } = await api.put(`/admin/forms/${id}`, schema);
    return data.data ?? data;
  },

  generateFormWithAi: async (payload: GenerateFormPayload): Promise<FormSchema> => { // prend le payload et lenvoi au backend
    const { data } = await api.post("/admin/forms/generate", payload);
    return data.data ?? data;
  },

  updateStep: async (
    id: string | number,
    data: { title?: string; description?: string }
  ) => {
    const response = await api.put(`/admin/steps/${id}`, data);
    return response.data;
  },

  deleteStep: async (id: string | number) => {
    const response = await api.delete(`/admin/steps/${id}`);
    return response.data;
  },

  publishForm: async (id: string | number) => {
    const { data } = await api.post(`/admin/forms/${id}/publish`);
    return data;
  },

  getForms: async (params: FormsQueryParams = {}): Promise<FormsListResponse> => {
    const { data } = await api.get("/admin/forms", { params });
    const paginator = data.data?.data ? data.data : data;

    return {
      data: paginator.data ?? [],
      total: paginator.total ?? 0,
      current_page: paginator.current_page ?? 1,
      last_page: paginator.last_page ?? 1,
    };
  },

  getFormResponses: async (formId: number | string): Promise<any[]> => {
    const { data } = await api.get(`/admin/forms/${formId}/responses`);
    return data.data?.data ?? data.data ?? data;
  },

  deleteForm: async (id: string | number) => {
    const { data } = await api.delete(`/admin/forms/${id}`);
    return data;
  },

  archiveForm: async (id: string | number) => {
    const { data } = await api.put(`/admin/forms/${id}`, { status: "archived" });
    return data;
  },

  restoreForm: async (id: string | number) => {
    const { data } = await api.put(`/admin/forms/${id}`, { status: "draft" });
    return data;
  },

  getGlobalStats: async (): Promise<any> => {
    const { data } = await api.get("/admin/stats");
    return data.data;
  },

  getPalette: async (): Promise<any[]> => {
    const { data } = await api.get("/form-fields/palette");
    if (Array.isArray(data)) {
      return data;
    }

    return Object.values(data || {}).flatMap((fields) =>
      Array.isArray(fields)
        ? fields
        : []
    );
  },
};
