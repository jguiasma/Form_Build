import api from "../../../shared/api/api";

export type UpdateProfilePayload = {
  name: string;
  phone_number?: string;
  specialty?: string;
  avatar?: string;
};

export const profileApi = {
  finalizeRegistration: async (formData: FormData): Promise<any> => {
    const response = await api.post("auth/finalize-registration", formData);
    return response.data;
  },

  updateProfile: async (payload: UpdateProfilePayload): Promise<any> => {
    const response = await api.put("auth/profile", payload);
    return response.data;
  },
};

