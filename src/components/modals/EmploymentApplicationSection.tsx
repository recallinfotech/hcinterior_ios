import React, { useState, useEffect } from 'react';
import {
  User,
  GraduationCap,
  Briefcase,
  Users,
  FileCheck,
  Plus,
  Trash2,
  Lock,
  Unlock,
  CheckCircle2,
  AlertCircle,
  Clock,
  Upload,
  ArrowLeft,
  Save,
  Send,
  Building,
  Phone,
  Calendar,
  Shield,
  FileText,
  Eye,
  Check,
  Landmark,
} from 'lucide-react';
import { UserData } from '../../services/authApi';
import {
  getEmploymentApplicationApi,
  saveEmploymentApplicationApi,
  EmploymentApplicationData,
  EducationRow,
  ReferenceRow,
  FamilyRow,
  ExperienceRow,
} from '../../services/userPortalApi';

interface EmploymentApplicationSectionProps {
  userData: UserData | null;
  authToken: string;
  showToast: (msg: string) => void;
  onBack: () => void;
  onStatusUpdated?: (status: string) => void;
}

type TabType = 'personal' | 'bank' | 'experience' | 'education' | 'family' | 'documents';

export const EmploymentApplicationSection: React.FC<EmploymentApplicationSectionProps> = ({
  userData,
  authToken,
  showToast,
  onBack,
  onStatusUpdated,
}) => {
  const [activeTab, setActiveTab] = useState<TabType>('personal');
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [isSaving, setIsSaving] = useState<boolean>(false);
  const [isUnlocked, setIsUnlocked] = useState<boolean>(false);

  const [officePlaces, setOfficePlaces] = useState<string[]>([
    'HC Interior Head Office, Noida - Head Office Campus, Noida',
  ]);
  const [sameAsCurrentAddress, setSameAsCurrentAddress] = useState<boolean>(false);

  // Form Fields
  const [formData, setFormData] = useState<EmploymentApplicationData>({
    fullname: userData?.fullname || '',
    date_of_birth: '',
    gender: 'male',
    maratial_status: 'Single',
    mobile: userData?.mobile || '',
    present_address: '',
    present_area: '',
    present_city: '',
    present_pincode: '',
    present_state: '',
    joining_date: '',
    employment_id: userData?.employment_id || '',
    father_name: '',
    father_mob_no: '',
    fresher_experience: 'Fresher',
    total_experience_years: '',
    last_salary: '',
    present_salary: '',
    aadhaar_no: '',
    pan_no: '',
    blood_group: '',
    present_contact_no: '',
    permanent_address: '',
    permanent_area: '',
    permanent_city: '',
    permanent_pincode: '',
    permanent_state: '',
    permanent_contact_no: '',
    relative_friend_in_company: '',
    previously_applied: '',
    declaration_date: new Date().toISOString().split('T')[0],
    declaration_place: '',
    bank_name: '',
    bank_branch_name: '',
    bank_account_holder_name: userData?.fullname || '',
    bank_account_number: '',
    bank_ifsc_code: '',
    bank_account_type: 'Savings',
    bank_passbook_doc: '',
    status: 'draft',
    educational_qualifications: [],
    professional_references: [
      { name: '', designation_relation: '', contact_no: '' },
    ],
    family_details: [],
    work_experience: [],
  });

  const makeDefaultMandatoryEducation = (): EducationRow[] => [
    {
      level: '10th',
      is_mandatory: true,
      school_college: '',
      from_period: '',
      to_period: '',
      division_grade: '',
      percentage: '',
      subjects: '',
    },
    {
      level: '12th',
      is_mandatory: true,
      school_college: '',
      from_period: '',
      to_period: '',
      division_grade: '',
      percentage: '',
      subjects: '',
    },
  ];

  const normalizeEduRows = (rawEdu: any[]): EducationRow[] => {
    const mapOne = (e: any, lvl: string, mand: boolean): EducationRow => ({
      level: lvl,
      is_mandatory: mand,
      school_college: String(e?.school_college ?? e?.institution ?? ''),
      from_period: String(e?.from_period ?? e?.from_year ?? ''),
      to_period: String(e?.to_period ?? e?.to_year ?? ''),
      division_grade: String(e?.division_grade ?? e?.div_grade ?? ''),
      percentage: String(e?.percentage ?? ''),
      subjects: String(e?.subjects ?? ''),
    });

    let row10: EducationRow = makeDefaultMandatoryEducation()[0];
    let row12: EducationRow = makeDefaultMandatoryEducation()[1];
    let has10 = false;
    let has12 = false;
    const extras: EducationRow[] = [];

    for (const e of rawEdu) {
      if (!e || typeof e !== 'object') continue;
      const rawLvl = String(e.level ?? e.qualification ?? '').trim();
      const normLvl = rawLvl.toLowerCase().replace(/\s+/g, '');
      if (!has10 && ['10th', '10', 'ssc', 'matric', 'class10', 'class10th', 'highschool'].includes(normLvl)) {
        row10 = mapOne(e, '10th', true);
        has10 = true;
        continue;
      }
      if (!has12 && ['12th', '12', 'hsc', 'intermediate', 'class12', 'class12th', 'seniorsecondary'].includes(normLvl)) {
        row12 = mapOne(e, '12th', true);
        has12 = true;
        continue;
      }
      const hasAny =
        String(e.school_college ?? e.institution ?? '').trim() !== '' ||
        String(e.from_period ?? e.from_year ?? '').trim() !== '' ||
        String(e.to_period ?? e.to_year ?? '').trim() !== '' ||
        String(e.division_grade ?? e.div_grade ?? '').trim() !== '' ||
        String(e.percentage ?? '').trim() !== '' ||
        String(e.subjects ?? '').trim() !== '';
      if (hasAny || rawLvl !== '') {
        extras.push(mapOne(e, rawLvl || 'Other / Higher', false));
      }
    }

    return [row10, row12, ...extras];
  };

  const [educationList, setEducationList] = useState<EducationRow[]>(makeDefaultMandatoryEducation);

  const [experienceList, setExperienceList] = useState<ExperienceRow[]>([]);

  const [familyList, setFamilyList] = useState<FamilyRow[]>([
    { name: '', relation: 'Father', occupation: '' },
  ]);

  const [references, setReferences] = useState<ReferenceRow[]>([
    { name: '', designation_relation: '', contact_no: '' },
  ]);

  const [declared, setDeclared] = useState<boolean>(true);

  // Load existing application
  useEffect(() => {
    let isMounted = true;
    async function loadData() {
      setIsLoading(true);
      try {
        const res = await getEmploymentApplicationApi(authToken, userData?.user_id);
        if (res && res.status && res.data && isMounted) {
          const d = res.data;
          const loadedOffices =
            Array.isArray(d.office_places) && d.office_places.length > 0
              ? d.office_places
              : ['HC Interior Head Office, Noida - Head Office Campus, Noida'];
          setOfficePlaces(loadedOffices);

          const resolvedPlace = (d.declaration_place || '').trim() || loadedOffices[0] || '';

          const rawGender = (d.gender || 'male').trim().toLowerCase();
          const normGender = ['male', 'female', 'other'].includes(rawGender) ? rawGender : 'male';
          const rawMarital = (d.maratial_status || d.marital_status || 'Single').trim();
          const normMarital =
            rawMarital.toLowerCase() === 'single'
              ? 'Single'
              : rawMarital.toLowerCase() === 'married'
                ? 'Married'
                : rawMarital.toLowerCase() === 'other'
                  ? 'Other'
                  : rawMarital || 'Single';

          setFormData((prev) => ({
            ...prev,
            ...d,
            fullname: d.fullname || d.applicant_name || userData?.fullname || prev.fullname,
            mobile: d.mobile || d.candidate_mobile || userData?.mobile || prev.mobile,
            gender: normGender,
            maratial_status: normMarital,
            employment_id: d.employment_id || userData?.employment_id || prev.employment_id,
            bank_account_holder_name: d.bank_account_holder_name || d.fullname || userData?.fullname || prev.bank_account_holder_name || '',
            bank_account_type: d.bank_account_type || prev.bank_account_type || 'Savings',
            declaration_place: resolvedPlace,
          }));

          if (
            (d.present_address || '').trim() !== '' &&
            (d.present_address || '') === (d.permanent_address || '') &&
            (d.present_area || '') === (d.permanent_area || '') &&
            (d.present_city || '') === (d.permanent_city || '') &&
            (d.present_pincode || '') === (d.permanent_pincode || '') &&
            (d.present_state || '') === (d.permanent_state || '')
          ) {
            setSameAsCurrentAddress(true);
          }

          if (d.status) {
            onStatusUpdated?.(d.status);
          }

          const parseArray = (val: any): any[] => {
            if (Array.isArray(val)) return val;
            if (typeof val === 'string' && val.trim()) {
              try {
                const parsed = JSON.parse(val);
                if (Array.isArray(parsed)) return parsed;
              } catch (_) {}
            }
            return [];
          };

          // Education (always ensure 10th & 12th mandatory rows first)
          const rawEdu = parseArray(d.educational_qualifications);
          setEducationList(normalizeEduRows(rawEdu));

          // Experience
          const rawExp = parseArray(d.work_experience);
          if (rawExp.length > 0) {
            setExperienceList(
              rawExp.map((ex: any) => ({
                company_name: ex.company_name ?? '',
                from_period: ex.from_period ?? ex.from_date ?? '',
                to_period: ex.to_period ?? ex.to_date ?? '',
                position_work: ex.position_work ?? ex.position_nature ?? '',
                ctc_pm: ex.ctc_pm ?? ex.ctc ?? '',
              }))
            );
          }

          // Family
          const rawFam = parseArray(d.family_details);
          if (rawFam.length > 0) {
            setFamilyList(
              rawFam.map((fm: any) => ({
                name: fm.name ?? '',
                relation: fm.relation || 'Father',
                occupation: fm.occupation ?? '',
              }))
            );
          }

          // References (Reference Person 1 only)
          const rawRef = parseArray(d.professional_references);
          if (rawRef.length > 0) {
            const r0 = rawRef[0] || {};
            setReferences([
              {
                name: r0.name ?? '',
                designation_relation: r0.designation_relation ?? r0.designation_or_relation ?? '',
                contact_no: r0.contact_no ?? '',
              },
            ]);
          }
        }
      } catch (e) {
        console.error('Error fetching employment application:', e);
      } finally {
        if (isMounted) setIsLoading(false);
      }
    }
    loadData();
    return () => {
      isMounted = false;
    };
  }, [authToken, userData?.user_id]);

  const isFormLocked = formData.status === 'approved' && !isUnlocked;

  const isFresherMode = !['Experienced', 'Experience'].includes(formData.fresher_experience || '');

  const updatePresentField = (
    field: 'present_address' | 'present_area' | 'present_city' | 'present_pincode' | 'present_state',
    value: string
  ) => {
    const permMap: Record<typeof field, keyof EmploymentApplicationData> = {
      present_address: 'permanent_address',
      present_area: 'permanent_area',
      present_city: 'permanent_city',
      present_pincode: 'permanent_pincode',
      present_state: 'permanent_state',
    };
    setFormData((prev) => {
      const next: EmploymentApplicationData = { ...prev, [field]: value };
      if (sameAsCurrentAddress) {
        (next as any)[permMap[field]] = value;
      }
      return next;
    });
  };

  const updatePermanentField = (
    field: 'permanent_address' | 'permanent_area' | 'permanent_city' | 'permanent_pincode' | 'permanent_state',
    value: string
  ) => {
    if (sameAsCurrentAddress) {
      setSameAsCurrentAddress(false);
    }
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleToggleSameAsCurrent = (checked: boolean) => {
    setSameAsCurrentAddress(checked);
    if (checked) {
      setFormData((prev) => ({
        ...prev,
        permanent_address: prev.present_address || '',
        permanent_area: prev.present_area || '',
        permanent_city: prev.present_city || '',
        permanent_pincode: prev.present_pincode || '',
        permanent_state: prev.present_state || '',
        permanent_contact_no:
          (prev.permanent_contact_no || '').trim() === '' && (prev.present_contact_no || '').trim() !== ''
            ? prev.present_contact_no
            : prev.permanent_contact_no,
      }));
    }
  };

  // File Upload Helper
  const handleFileUpload = (
    field: 'photograph' | 'aadhaar_card_doc' | 'pan_card_doc' | 'driving_license_doc' | 'signature_doc' | 'bank_passbook_doc',
    file: File
  ) => {
    const reader = new FileReader();
    reader.onload = (e) => {
      const b64 = e.target?.result as string;
      setFormData((prev) => ({
        ...prev,
        [field]: b64,
        [`${field}_url`]: b64,
      }));
      showToast(`${field.replace(/_/g, ' ').toUpperCase()} selected!`);
    };
    reader.readAsDataURL(file);
  };

  // Submit / Draft Handler
  const handleSubmit = async (action: 'draft' | 'submit') => {
    if (action === 'submit' && !declared) {
      showToast('Please check the declaration box before submitting.');
      return;
    }

    if (action === 'submit') {
      if (!formData.aadhaar_no && !formData.pan_no) {
        setActiveTab('personal');
        showToast('Please provide Aadhaar Number or PAN Number.');
        return;
      }
      const row10 = educationList[0];
      const row12 = educationList[1];
      const isFilledEdu = (row?: EducationRow) =>
        Boolean(
          row &&
            row.school_college.trim() !== '' &&
            row.from_period.trim() !== '' &&
            row.to_period.trim() !== '' &&
            (row.percentage.trim() !== '' || row.division_grade.trim() !== '')
        );
      if (!isFilledEdu(row10) || !isFilledEdu(row12)) {
        setActiveTab('education');
        showToast('10th and 12th qualifications (School/Board, From, To, % Age/Grade) are mandatory.');
        return;
      }
    }

    setIsSaving(true);
    try {
      const payload: any = {
        ...formData,
        candidate_mobile: formData.mobile || '',
        marital_status: formData.maratial_status || 'Single',
        fresher_experience: isFresherMode ? 'Fresher' : 'Experienced',
        total_experience_years: isFresherMode ? '' : formData.total_experience_years || '',
        last_salary: isFresherMode ? '' : formData.last_salary || '',
        present_salary: formData.present_salary || '',
        educational_qualifications: educationList,
        work_experience: experienceList,
        family_details: familyList,
        professional_references: references.slice(0, 1),
        action,
        token: authToken,
        user_id: userData?.user_id,
      };

      const res = await saveEmploymentApplicationApi(payload);
      if (res && res.status) {
        showToast(action === 'submit' ? 'Application submitted for HR Verification!' : 'Draft saved successfully!');
        setFormData((prev) => ({
          ...prev,
          status: res.form_status as any || (action === 'submit' ? 'submitted' : 'draft'),
        }));
        onStatusUpdated?.(res.form_status || (action === 'submit' ? 'submitted' : 'draft'));
        if (action === 'submit') {
          setIsUnlocked(false);
        }
      } else {
        showToast(res?.message || 'Failed to save form. Please try again.');
      }
    } catch (e) {
      console.error(e);
      showToast('An error occurred while saving the form.');
    } finally {
      setIsSaving(false);
    }
  };

  if (isLoading) {
    return (
      <div className="py-12 flex flex-col items-center justify-center space-y-3">
        <div className="w-8 h-8 border-2 border-amber-400 border-t-transparent rounded-full animate-spin" />
        <p className="text-xs text-zinc-400 font-medium">Loading Employment Application...</p>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {/* Top Banner / Status Card */}
      <div className="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 shadow-lg relative overflow-hidden">
        <div className="flex items-center justify-between">
          <div className="flex items-center space-x-2.5">
            <div className="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-amber-400">
              <FileCheck className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-xs font-bold text-white tracking-wide">Employment Application Form</h3>
              <p className="text-[10px] text-zinc-400">High Creation Interior Projects Pvt. Ltd.</p>
            </div>
          </div>

          <div>
            {formData.status === 'approved' && (
              <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40">
                <CheckCircle2 className="w-3 h-3" />
                <span>HR Approved</span>
              </span>
            )}
            {formData.status === 'submitted' && (
              <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/40">
                <Clock className="w-3 h-3" />
                <span>Pending HR Review</span>
              </span>
            )}
            {formData.status === 'rejected' && (
              <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/40">
                <AlertCircle className="w-3 h-3" />
                <span>Changes Requested</span>
              </span>
            )}
            {(!formData.status || formData.status === 'draft') && (
              <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-zinc-800 text-zinc-300 border border-zinc-700">
                <span>Draft / Not Submitted</span>
              </span>
            )}
          </div>
        </div>

        {/* Status Alert Details */}
        {formData.status === 'approved' && (
          <div className="mt-3 p-2.5 rounded-xl bg-emerald-950/30 border border-emerald-500/30 text-emerald-300 text-[11px] flex items-center justify-between">
            <div className="flex items-center space-x-2">
              <Check className="w-4 h-4 shrink-0 text-emerald-400" />
              <span>Your employment profile is verified and approved.</span>
            </div>
            {isFormLocked ? (
              <button
                type="button"
                onClick={() => {
                  if (confirm('Editing an approved form will require HR re-verification. Continue?')) {
                    setIsUnlocked(true);
                  }
                }}
                className="text-[10px] px-2 py-1 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-amber-300 flex items-center space-x-1 cursor-pointer transition-colors"
              >
                <Unlock className="w-3 h-3" />
                <span>Edit Info</span>
              </button>
            ) : (
              <span className="text-[10px] text-amber-400 font-bold flex items-center space-x-1">
                <Unlock className="w-3 h-3" />
                <span>Unlocked for editing</span>
              </span>
            )}
          </div>
        )}

        {formData.status === 'rejected' && formData.rejection_reason && (
          <div className="mt-3 p-2.5 rounded-xl bg-rose-950/40 border border-rose-500/40 text-rose-300 text-[11px] flex items-start space-x-2">
            <AlertCircle className="w-4 h-4 shrink-0 text-rose-400 mt-0.5" />
            <div>
              <span className="font-bold">HR Feedback: </span>
              <span>{formData.rejection_reason}</span>
            </div>
          </div>
        )}
      </div>

      {/* Navigation Stepper / Tabs */}
      <div className="flex bg-zinc-950 p-1 rounded-xl border border-zinc-800 space-x-1 overflow-x-auto text-[11px] scrollbar-none">
        <button
          type="button"
          onClick={() => setActiveTab('personal')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'personal' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <User className="w-3.5 h-3.5" />
          <span>Personal</span>
        </button>

        <button
          type="button"
          onClick={() => setActiveTab('bank')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'bank' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <Landmark className="w-3.5 h-3.5" />
          <span>Bank</span>
        </button>

        <button
          type="button"
          onClick={() => setActiveTab('experience')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'experience' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <Briefcase className="w-3.5 h-3.5" />
          <span>Experience</span>
        </button>

        <button
          type="button"
          onClick={() => setActiveTab('education')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'education' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <GraduationCap className="w-3.5 h-3.5" />
          <span>Education</span>
        </button>

        <button
          type="button"
          onClick={() => setActiveTab('family')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'family' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <Users className="w-3.5 h-3.5" />
          <span>Family & Ref</span>
        </button>

        <button
          type="button"
          onClick={() => setActiveTab('documents')}
          className={`flex-1 py-1.5 px-2 rounded-lg font-bold flex items-center justify-center space-x-1 whitespace-nowrap transition-colors cursor-pointer ${
            activeTab === 'documents' ? 'bg-amber-500 text-zinc-950 shadow-sm' : 'text-zinc-400 hover:text-zinc-200'
          }`}
        >
          <Shield className="w-3.5 h-3.5" />
          <span>Docs & Sign</span>
        </button>
      </div>

      {/* ========================================================= */}
      {/* TAB 1: PERSONAL & IDENTITY DETAILS                        */}
      {/* ========================================================= */}
      {activeTab === 'personal' && (
        <div className="space-y-3.5 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          {/* Read-only / Pre-synced Info Alert */}
          <div className="text-[10px] text-zinc-400 bg-zinc-950/70 p-2.5 rounded-xl border border-zinc-800 flex items-center space-x-2">
            <Shield className="w-3.5 h-3.5 text-amber-400 shrink-0" />
            <span>Core account fields (Name, Mobile, DOB, Gender) are pre-synced from your profile.</span>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Applicant Full Name</label>
              <input
                type="text"
                disabled
                value={formData.fullname || ''}
                className="w-full mt-1 bg-zinc-950/90 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-zinc-300 font-medium opacity-80 cursor-not-allowed"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Date of Joining</label>
              <input
                type="text"
                disabled
                value={(() => {
                  const jd = (formData.joining_date || '').trim();
                  if (!jd) return 'N/A';
                  const m = jd.match(/^(\d{4})-(\d{2})-(\d{2})/);
                  return m ? `${m[3]}-${m[2]}-${m[1]}` : jd;
                })()}
                className="w-full mt-1 bg-zinc-950/90 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-zinc-300 font-medium opacity-80 cursor-not-allowed"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Candidate Mobile</label>
              <input
                type="tel"
                disabled={isFormLocked}
                value={formData.mobile || ''}
                onChange={(e) => setFormData({ ...formData, mobile: e.target.value, candidate_mobile: e.target.value })}
                placeholder="Candidate mobile number"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Father Name</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.father_name || ''}
                onChange={(e) => setFormData({ ...formData, father_name: e.target.value })}
                placeholder="Father Name"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Father / Emergency Mob. No</label>
              <input
                type="tel"
                disabled={isFormLocked}
                value={formData.father_mob_no || ''}
                onChange={(e) => setFormData({ ...formData, father_mob_no: e.target.value })}
                placeholder="e.g. 9876543210"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Date of Birth</label>
              <input
                type="date"
                disabled={isFormLocked}
                value={formData.date_of_birth || ''}
                onChange={(e) => setFormData({ ...formData, date_of_birth: e.target.value })}
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Gender</label>
              <select
                disabled={isFormLocked}
                value={formData.gender || 'male'}
                onChange={(e) => setFormData({ ...formData, gender: e.target.value })}
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white focus:border-amber-400 focus:outline-none"
              >
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Marital Status</label>
              <select
                disabled={isFormLocked}
                value={formData.maratial_status || 'Single'}
                onChange={(e) => setFormData({ ...formData, maratial_status: e.target.value })}
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white focus:border-amber-400 focus:outline-none"
              >
                <option value="Single">Single</option>
                <option value="Married">Married</option>
                <option value="Other">Other</option>
                {!['Single', 'Married', 'Other'].includes(formData.maratial_status || 'Single') && (
                  <option value={formData.maratial_status}>{formData.maratial_status}</option>
                )}
              </select>
            </div>
          </div>

          {/* Identity Card Numbers */}
          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Aadhaar Number *</label>
              <input
                type="text"
                disabled={isFormLocked}
                maxLength={14}
                value={formData.aadhaar_no || ''}
                onChange={(e) => setFormData({ ...formData, aadhaar_no: e.target.value })}
                placeholder="12-digit Aadhaar No"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none font-mono"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">PAN Card Number *</label>
              <input
                type="text"
                disabled={isFormLocked}
                maxLength={10}
                value={formData.pan_no || ''}
                onChange={(e) => setFormData({ ...formData, pan_no: e.target.value.toUpperCase() })}
                placeholder="10-digit PAN No"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none font-mono uppercase"
              />
            </div>
          </div>

          <div>
            <label className="text-[10px] font-semibold text-zinc-400">Blood Group</label>
            <input
              type="text"
              list="emp-blood-group-list"
              disabled={isFormLocked}
              value={formData.blood_group || ''}
              onChange={(e) => setFormData({ ...formData, blood_group: e.target.value })}
              placeholder="e.g. O+, B+, A+"
              className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
            />
            <datalist id="emp-blood-group-list">
              <option value="A+" />
              <option value="A-" />
              <option value="B+" />
              <option value="B-" />
              <option value="O+" />
              <option value="O-" />
              <option value="AB+" />
              <option value="AB-" />
            </datalist>
          </div>

          {/* Present Address */}
          <div className="p-3 bg-zinc-950/70 rounded-xl border border-zinc-800 space-y-2.5">
            <div className="text-[11px] font-bold text-amber-400">
              Present Address (complete address with pin code)
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Address</label>
              <textarea
                rows={2}
                disabled={isFormLocked}
                value={formData.present_address || ''}
                onChange={(e) => updatePresentField('present_address', e.target.value)}
                placeholder="House No / Flat / Street / Sector"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl p-2.5 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div className="grid grid-cols-2 gap-2">
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">Area</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.present_area || ''}
                  onChange={(e) => updatePresentField('present_area', e.target.value)}
                  placeholder="Area / Locality"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">City</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.present_city || ''}
                  onChange={(e) => updatePresentField('present_city', e.target.value)}
                  placeholder="City"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
            </div>
            <div className="grid grid-cols-2 gap-2">
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">Pincode</label>
                <input
                  type="text"
                  maxLength={10}
                  disabled={isFormLocked}
                  value={formData.present_pincode || ''}
                  onChange={(e) => updatePresentField('present_pincode', e.target.value)}
                  placeholder="Pin Code"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">State</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.present_state || ''}
                  onChange={(e) => updatePresentField('present_state', e.target.value)}
                  placeholder="State"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Present Address Contact No</label>
              <input
                type="tel"
                disabled={isFormLocked}
                value={formData.present_contact_no || ''}
                onChange={(e) => setFormData({ ...formData, present_contact_no: e.target.value })}
                placeholder="Contact number at present address"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          {/* Permanent Address */}
          <div className="p-3 bg-zinc-950/70 rounded-xl border border-zinc-800 space-y-2.5">
            <div className="flex items-center justify-between flex-wrap gap-2">
              <div className="text-[11px] font-bold text-amber-400">
                Permanent Address (complete address with pin code)
              </div>
              {!isFormLocked && (
                <label className="inline-flex items-center space-x-1.5 text-[10px] font-semibold text-amber-300 bg-amber-500/10 border border-amber-500/40 px-2 py-1 rounded-lg cursor-pointer">
                  <input
                    type="checkbox"
                    checked={sameAsCurrentAddress}
                    onChange={(e) => handleToggleSameAsCurrent(e.target.checked)}
                    className="rounded border-zinc-700 text-amber-500 bg-zinc-900"
                  />
                  <span>Current Address is Permanent</span>
                </label>
              )}
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Address</label>
              <textarea
                rows={2}
                disabled={isFormLocked}
                value={formData.permanent_address || ''}
                onChange={(e) => updatePermanentField('permanent_address', e.target.value)}
                placeholder="House No / Flat / Street / Village"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl p-2.5 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div className="grid grid-cols-2 gap-2">
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">Area</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.permanent_area || ''}
                  onChange={(e) => updatePermanentField('permanent_area', e.target.value)}
                  placeholder="Area / Locality"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">City</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.permanent_city || ''}
                  onChange={(e) => updatePermanentField('permanent_city', e.target.value)}
                  placeholder="City"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
            </div>
            <div className="grid grid-cols-2 gap-2">
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">Pincode</label>
                <input
                  type="text"
                  maxLength={10}
                  disabled={isFormLocked}
                  value={formData.permanent_pincode || ''}
                  onChange={(e) => updatePermanentField('permanent_pincode', e.target.value)}
                  placeholder="Pin Code"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
              <div>
                <label className="text-[10px] font-semibold text-zinc-400">State</label>
                <input
                  type="text"
                  disabled={isFormLocked}
                  value={formData.permanent_state || ''}
                  onChange={(e) => updatePermanentField('permanent_state', e.target.value)}
                  placeholder="State"
                  className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
                />
              </div>
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Permanent Address Contact No</label>
              <input
                type="tel"
                disabled={isFormLocked}
                value={formData.permanent_contact_no || ''}
                onChange={(e) => setFormData({ ...formData, permanent_contact_no: e.target.value })}
                placeholder="Contact number at permanent address"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>
        </div>
      )}

      {/* ========================================================= */}
      {/* TAB 2: BANK ACCOUNT DETAILS                               */}
      {/* ========================================================= */}
      {activeTab === 'bank' && (
        <div className="space-y-3.5 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          <div className="flex items-center space-x-2">
            <Landmark className="w-4 h-4 text-amber-400" />
            <div>
              <h4 className="text-xs font-bold text-white">Bank Account Details</h4>
              <p className="text-[10px] text-zinc-400">Used for salary credit and payroll processing</p>
            </div>
          </div>

          <div className="grid grid-cols-1 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Account Holder Name</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.bank_account_holder_name || ''}
                onChange={(e) => setFormData({ ...formData, bank_account_holder_name: e.target.value })}
                placeholder="Name as per bank passbook"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Bank Name</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.bank_name || ''}
                onChange={(e) => setFormData({ ...formData, bank_name: e.target.value })}
                placeholder="e.g. HDFC Bank, SBI"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Branch Name</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.bank_branch_name || ''}
                onChange={(e) => setFormData({ ...formData, bank_branch_name: e.target.value })}
                placeholder="e.g. Sector 63 Noida"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Account Number</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.bank_account_number || ''}
                onChange={(e) => setFormData({ ...formData, bank_account_number: e.target.value })}
                placeholder="Bank Account No."
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none font-mono"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">IFSC Code</label>
              <input
                type="text"
                disabled={isFormLocked}
                maxLength={15}
                value={formData.bank_ifsc_code || ''}
                onChange={(e) => setFormData({ ...formData, bank_ifsc_code: e.target.value.toUpperCase() })}
                placeholder="e.g. HDFC0001234"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none font-mono uppercase"
              />
            </div>
          </div>

          <div>
            <label className="text-[10px] font-semibold text-zinc-400">Account Type</label>
            <select
              disabled={isFormLocked}
              value={formData.bank_account_type || 'Savings'}
              onChange={(e) => setFormData({ ...formData, bank_account_type: e.target.value })}
              className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white focus:border-amber-400 focus:outline-none"
            >
              <option value="Savings">Savings</option>
              <option value="Current">Current</option>
              <option value="Salary">Salary</option>
            </select>
          </div>

          <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
            <span className="text-[10px] font-bold text-zinc-300">Cancelled Cheque / Bank Passbook</span>
            {formData.bank_passbook_doc || formData.bank_passbook_url ? (
              <div className="flex flex-col items-center gap-1">
                <div className="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                  <CheckCircle2 className="w-4 h-4" />
                  <span>Attached</span>
                </div>
                {(formData.bank_passbook_url || formData.bank_passbook_doc || '').startsWith('http') && (
                  <a
                    href={formData.bank_passbook_url || formData.bank_passbook_doc}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-[9px] text-sky-400 underline flex items-center gap-1"
                  >
                    <Eye className="w-3 h-3" /> View Current Bank Document
                  </a>
                )}
              </div>
            ) : (
              <span className="text-[10px] text-zinc-500">Not uploaded</span>
            )}
            {!isFormLocked && (
              <label className="text-[9px] px-2.5 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/40 rounded-lg cursor-pointer hover:bg-sky-500/30 transition-colors">
                Attach Cheque / Passbook
                <input
                  type="file"
                  accept="image/*,application/pdf"
                  className="hidden"
                  onChange={(e) => e.target.files?.[0] && handleFileUpload('bank_passbook_doc', e.target.files[0])}
                />
              </label>
            )}
          </div>
        </div>
      )}

      {/* ========================================================= */}
      {/* TAB 2: WORK EXPERIENCE & COMPENSATION                    */}
      {/* ========================================================= */}
      {activeTab === 'experience' && (
        <div className="space-y-3.5 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          {/* Fresher vs Experience Toggle */}
          <div className="flex bg-zinc-950 p-1 rounded-xl border border-zinc-800">
            <button
              type="button"
              disabled={isFormLocked}
              onClick={() =>
                setFormData({
                  ...formData,
                  fresher_experience: 'Fresher',
                  total_experience_years: '',
                  last_salary: '',
                })
              }
              className={`flex-1 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer ${
                isFresherMode
                  ? 'bg-amber-500 text-zinc-950 shadow-sm'
                  : 'text-zinc-400 hover:text-white'
              }`}
            >
              Fresher
            </button>
            <button
              type="button"
              disabled={isFormLocked}
              onClick={() => setFormData({ ...formData, fresher_experience: 'Experienced' })}
              className={`flex-1 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer ${
                !isFresherMode
                  ? 'bg-amber-500 text-zinc-950 shadow-sm'
                  : 'text-zinc-400 hover:text-white'
              }`}
            >
              Experienced
            </button>
          </div>

          <div className="grid grid-cols-3 gap-2">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Total Exp. (Yrs)</label>
              <input
                type="text"
                disabled={isFormLocked || isFresherMode}
                value={isFresherMode ? '' : formData.total_experience_years || ''}
                onChange={(e) => setFormData({ ...formData, total_experience_years: e.target.value })}
                placeholder="e.g. 2.5"
                className={`w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none ${
                  isFresherMode ? 'opacity-50 cursor-not-allowed' : ''
                }`}
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Last Salary</label>
              <input
                type="text"
                disabled={isFormLocked || isFresherMode}
                value={isFresherMode ? '' : formData.last_salary || ''}
                onChange={(e) => setFormData({ ...formData, last_salary: e.target.value })}
                placeholder="Rs. PM"
                className={`w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none ${
                  isFresherMode ? 'opacity-50 cursor-not-allowed' : ''
                }`}
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">Present Salary (₹)</label>
              <input
                type="text"
                disabled={isFormLocked}
                value={formData.present_salary || ''}
                onChange={(e) => setFormData({ ...formData, present_salary: e.target.value })}
                placeholder="Offered / Present CTC"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          {/* Company Connections (matches Web Section 3) */}
          <div className="space-y-2 pt-2 border-t border-zinc-800">
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">
                Relative and / or Friend(s) in Company
              </label>
              <textarea
                rows={2}
                disabled={isFormLocked}
                value={formData.relative_friend_in_company || ''}
                onChange={(e) => setFormData({ ...formData, relative_friend_in_company: e.target.value })}
                placeholder="Give details if any relative/friend works in High Creation Interior"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl p-2.5 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
            <div>
              <label className="text-[10px] font-semibold text-zinc-400">
                Ever Applied or Interviewed in Company Before
              </label>
              <textarea
                rows={2}
                disabled={isFormLocked}
                value={formData.previously_applied || ''}
                onChange={(e) => setFormData({ ...formData, previously_applied: e.target.value })}
                placeholder="Give details if interviewed previously"
                className="w-full mt-1 bg-zinc-950 border border-zinc-800 rounded-xl p-2.5 text-xs text-white placeholder-zinc-600 focus:border-amber-400 focus:outline-none"
              />
            </div>
          </div>

          {/* Past Employment Experience Table */}
          {!isFresherMode && (
            <div className="space-y-2 pt-2 border-t border-zinc-800">
              <div className="flex items-center justify-between">
                <span className="text-[11px] font-bold text-white flex items-center space-x-1.5">
                  <Building className="w-3.5 h-3.5 text-amber-400" />
                  <span>Work Experience Details</span>
                </span>
                {!isFormLocked && (
                  <button
                    type="button"
                    onClick={() =>
                      setExperienceList([
                        ...experienceList,
                        { company_name: '', from_period: '', to_period: '', position_work: '', ctc_pm: '' },
                      ])
                    }
                    className="text-[10px] px-2 py-1 bg-amber-500/20 text-amber-300 border border-amber-500/40 rounded-lg flex items-center space-x-1 cursor-pointer hover:bg-amber-500/30"
                  >
                    <Plus className="w-3 h-3" />
                    <span>Add Company</span>
                  </button>
                )}
              </div>

              {experienceList.length === 0 ? (
                <p className="text-[10px] text-zinc-500 italic p-3 text-center bg-zinc-950/40 rounded-xl border border-zinc-800/60">
                  No previous companies added. Click "+ Add Company" to list work history.
                </p>
              ) : (
                <div className="space-y-2">
                  {experienceList.map((exp, idx) => (
                    <div key={idx} className="p-2.5 bg-zinc-950/80 rounded-xl border border-zinc-800 space-y-2 relative">
                      <div className="flex items-center justify-between">
                        <span className="text-[10px] font-bold text-amber-400">Employer #{idx + 1}</span>
                        {!isFormLocked && (
                          <button
                            type="button"
                            onClick={() => setExperienceList(experienceList.filter((_, i) => i !== idx))}
                            className="text-rose-400 hover:text-rose-300 p-0.5"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        )}
                      </div>

                      <div>
                        <input
                          type="text"
                          disabled={isFormLocked}
                          value={exp.company_name}
                          onChange={(e) => {
                            const updated = [...experienceList];
                            updated[idx].company_name = e.target.value;
                            setExperienceList(updated);
                          }}
                          placeholder="Name of the Company"
                          className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                        />
                      </div>

                      <div className="grid grid-cols-2 gap-2">
                        <input
                          type="text"
                          disabled={isFormLocked}
                          value={exp.from_period}
                          onChange={(e) => {
                            const updated = [...experienceList];
                            updated[idx].from_period = e.target.value;
                            setExperienceList(updated);
                          }}
                          placeholder="From (e.g. Jan 2022)"
                          className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                        />
                        <input
                          type="text"
                          disabled={isFormLocked}
                          value={exp.to_period}
                          onChange={(e) => {
                            const updated = [...experienceList];
                            updated[idx].to_period = e.target.value;
                            setExperienceList(updated);
                          }}
                          placeholder="To (e.g. Feb 2024)"
                          className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                        />
                      </div>

                      <div className="grid grid-cols-2 gap-2">
                        <input
                          type="text"
                          disabled={isFormLocked}
                          value={exp.position_work}
                          onChange={(e) => {
                            const updated = [...experienceList];
                            updated[idx].position_work = e.target.value;
                            setExperienceList(updated);
                          }}
                          placeholder="Position held / Sector"
                          className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                        />
                        <input
                          type="text"
                          disabled={isFormLocked}
                          value={exp.ctc_pm}
                          onChange={(e) => {
                            const updated = [...experienceList];
                            updated[idx].ctc_pm = e.target.value;
                            setExperienceList(updated);
                          }}
                          placeholder="CTC (PM)"
                          className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                        />
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}
        </div>
      )}

      {/* ========================================================= */}
      {/* TAB 3: EDUCATIONAL & PROFESSIONAL QUALIFICATION          */}
      {/* ========================================================= */}
      {activeTab === 'education' && (
        <div className="space-y-3.5 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          <div className="flex items-center justify-between">
            <div>
              <h4 className="text-xs font-bold text-white flex items-center space-x-1.5">
                <GraduationCap className="w-4 h-4 text-amber-400" />
                <span>Qualifications (10th & 12th Mandatory)</span>
              </h4>
              <p className="text-[10px] text-zinc-400">10th and 12th are mandatory; add additional rows below if needed</p>
            </div>
            {!isFormLocked && (
              <button
                type="button"
                onClick={() =>
                  setEducationList([
                    ...educationList,
                    {
                      level: '',
                      is_mandatory: false,
                      school_college: '',
                      from_period: '',
                      to_period: '',
                      division_grade: '',
                      percentage: '',
                      subjects: '',
                    },
                  ])
                }
                className="text-[10px] px-2 py-1 bg-amber-500/20 text-amber-300 border border-amber-500/40 rounded-lg flex items-center space-x-1 cursor-pointer hover:bg-amber-500/30"
              >
                <Plus className="w-3 h-3" />
                <span>Add Row</span>
              </button>
            )}
          </div>

          <div className="space-y-3">
            {educationList.map((edu, idx) => {
              const isMandatory = idx < 2 || Boolean(edu.is_mandatory);
              const mandTitle = idx === 0 ? '10th' : idx === 1 ? '12th' : (edu.level || `Qualification #${idx + 1}`);
              return (
                <div
                  key={idx}
                  className={`p-3 rounded-xl border space-y-2 relative ${
                    isMandatory ? 'bg-amber-950/15 border-amber-500/40' : 'bg-zinc-950/80 border-zinc-800'
                  }`}
                >
                  <div className="flex items-center justify-between">
                    {isMandatory ? (
                      <span className="text-[10px] font-bold text-amber-400 flex items-center space-x-1">
                        <span>{mandTitle} (Mandatory) *</span>
                      </span>
                    ) : (
                      <span className="text-[10px] font-bold text-zinc-300">
                        Additional Qualification #{idx - 1}
                      </span>
                    )}
                    {isMandatory ? (
                      <span className="text-[9px] font-semibold text-amber-300/90 bg-amber-500/15 border border-amber-500/30 px-2 py-0.5 rounded-full flex items-center space-x-1">
                        <Lock className="w-2.5 h-2.5" />
                        <span>Required</span>
                      </span>
                    ) : (
                      !isFormLocked && (
                        <button
                          type="button"
                          onClick={() => setEducationList(educationList.filter((_, i) => i !== idx))}
                          className="text-rose-400 hover:text-rose-300 p-0.5 cursor-pointer"
                          title="Delete Row"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      )
                    )}
                  </div>

                  {!isMandatory && (
                    <div>
                      <input
                        type="text"
                        disabled={isFormLocked}
                        value={edu.level || ''}
                        onChange={(e) => {
                          const updated = [...educationList];
                          updated[idx].level = e.target.value;
                          setEducationList(updated);
                        }}
                        placeholder="Qualification (e.g. Graduation / Diploma / PG)"
                        className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                      />
                    </div>
                  )}

                  <div>
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.school_college}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].school_college = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder={
                        isMandatory
                          ? `${mandTitle} School / Board Name *`
                          : 'School / College / University or Institution'
                      }
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                  </div>

                  <div className="grid grid-cols-4 gap-1.5">
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.from_period}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].from_period = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder={isMandatory ? 'From Yr *' : 'From Yr'}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.to_period}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].to_period = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder={isMandatory ? 'To Yr *' : 'To Yr'}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.division_grade}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].division_grade = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder="Div / Grade"
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.percentage}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].percentage = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder={isMandatory ? '% Age *' : '% Age'}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                  </div>

                  <div>
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={edu.subjects}
                      onChange={(e) => {
                        const updated = [...educationList];
                        updated[idx].subjects = e.target.value;
                        setEducationList(updated);
                      }}
                      placeholder={
                        idx === 0
                          ? 'Subjects (e.g. All Subjects)'
                          : idx === 1
                            ? 'Stream / Subjects (e.g. PCM, Commerce, Arts)'
                            : 'Subjects / Major'
                      }
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {/* ========================================================= */}
      {/* TAB 4: FAMILY DETAILS & PROFESSIONAL REFERENCES          */}
      {/* ========================================================= */}
      {activeTab === 'family' && (
        <div className="space-y-4 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          {/* Professional References */}
          <div className="space-y-2.5">
            <h4 className="text-xs font-bold text-white flex items-center space-x-1.5">
              <Users className="w-4 h-4 text-amber-400" />
              <span>Professional References (From Last Company)</span>
            </h4>

            <div className="space-y-2">
              {references.slice(0, 1).map((ref, idx) => (
                <div key={idx} className="p-2.5 bg-zinc-950/80 rounded-xl border border-zinc-800 space-y-2">
                  <span className="text-[10px] font-bold text-amber-400">Reference Person 1</span>
                  <div className="grid grid-cols-3 gap-1.5">
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={ref.name}
                      onChange={(e) => {
                        const updated = [...references];
                        updated[idx].name = e.target.value;
                        setReferences(updated);
                      }}
                      placeholder="Full Name"
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={ref.designation_relation}
                      onChange={(e) => {
                        const updated = [...references];
                        updated[idx].designation_relation = e.target.value;
                        setReferences(updated);
                      }}
                      placeholder="Designation / Rel."
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <input
                      type="tel"
                      disabled={isFormLocked}
                      value={ref.contact_no}
                      onChange={(e) => {
                        const updated = [...references];
                        updated[idx].contact_no = e.target.value;
                        setReferences(updated);
                      }}
                      placeholder="Contact No."
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* Family Details */}
          <div className="space-y-2.5 pt-2 border-t border-zinc-800">
            <div className="flex items-center justify-between">
              <div>
                <h4 className="text-xs font-bold text-white flex items-center space-x-1.5">
                  <Users className="w-4 h-4 text-emerald-400" />
                  <span>Family Details</span>
                </h4>
                <p className="text-[10px] text-zinc-400">Members of your immediate family (Parents, Spouse, Children)</p>
              </div>
              {!isFormLocked && (
                <button
                  type="button"
                  onClick={() =>
                    setFamilyList([...familyList, { name: '', relation: 'Father', occupation: '' }])
                  }
                  className="text-[10px] px-2 py-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 rounded-lg flex items-center space-x-1 cursor-pointer hover:bg-emerald-500/30"
                >
                  <Plus className="w-3 h-3" />
                  <span>Add Member</span>
                </button>
              )}
            </div>

            <div className="space-y-2">
              {familyList.map((fam, idx) => (
                <div key={idx} className="p-2.5 bg-zinc-950/80 rounded-xl border border-zinc-800 space-y-2">
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold text-emerald-400">Member #{idx + 1}</span>
                    {!isFormLocked && familyList.length > 1 && (
                      <button
                        type="button"
                        onClick={() => setFamilyList(familyList.filter((_, i) => i !== idx))}
                        className="text-rose-400 hover:text-rose-300 p-0.5"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>

                  <div className="grid grid-cols-2 gap-2">
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={fam.name}
                      onChange={(e) => {
                        const updated = [...familyList];
                        updated[idx].name = e.target.value;
                        setFamilyList(updated);
                      }}
                      placeholder="Name"
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                    <select
                      disabled={isFormLocked}
                      value={fam.relation || 'Father'}
                      onChange={(e) => {
                        const updated = [...familyList];
                        updated[idx].relation = e.target.value;
                        setFamilyList(updated);
                      }}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none"
                    >
                      <option value="Father">Father</option>
                      <option value="Mother">Mother</option>
                      <option value="Spouse">Spouse</option>
                      <option value="Brother">Brother</option>
                      <option value="Sister">Sister</option>
                      <option value="Child">Child</option>
                      <option value="Other">Other</option>
                      {fam.relation && !['Father', 'Mother', 'Spouse', 'Brother', 'Sister', 'Child', 'Other'].includes(fam.relation) && (
                        <option value={fam.relation}>{fam.relation}</option>
                      )}
                    </select>
                  </div>

                  <div>
                    <input
                      type="text"
                      disabled={isFormLocked}
                      value={fam.occupation}
                      onChange={(e) => {
                        const updated = [...familyList];
                        updated[idx].occupation = e.target.value;
                        setFamilyList(updated);
                      }}
                      placeholder="Occupation"
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-zinc-600 focus:outline-none"
                    />
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* ========================================================= */}
      {/* TAB 5: DOCUMENTS UPLOAD & DECLARATION                     */}
      {/* ========================================================= */}
      {activeTab === 'documents' && (
        <div className="space-y-4 bg-zinc-900/60 border border-zinc-800/80 p-3.5 rounded-2xl">
          <div className="text-[11px] font-bold text-white flex items-center space-x-1.5">
            <FileText className="w-4 h-4 text-amber-400" />
            <span>Document Attachments & Photo</span>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            {/* 1. Photograph */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">Recent Photograph</span>
              {formData.photograph || formData.photograph_url ? (
                <div className="w-16 h-16 rounded-xl overflow-hidden border border-amber-500/40 shadow-sm relative group">
                  <img
                    src={formData.photograph_url || formData.photograph}
                    alt="Photo"
                    className="w-full h-full object-cover"
                  />
                </div>
              ) : (
                <div className="w-16 h-16 rounded-xl bg-zinc-900 border border-dashed border-zinc-700 flex items-center justify-center text-zinc-500">
                  <User className="w-6 h-6" />
                </div>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-amber-500/20 text-amber-300 border border-amber-500/40 rounded-lg cursor-pointer hover:bg-amber-500/30 transition-colors">
                  Upload Photo
                  <input
                    type="file"
                    accept="image/*"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('photograph', e.target.files[0])}
                  />
                </label>
              )}
            </div>

            {/* 2. Signature */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">Applicant Signature</span>
              {formData.signature_doc || formData.signature_url ? (
                <div className="w-24 h-14 rounded-xl overflow-hidden border border-emerald-500/40 bg-white p-1">
                  <img
                    src={formData.signature_url || formData.signature_doc}
                    alt="Signature"
                    className="w-full h-full object-contain"
                  />
                </div>
              ) : (
                <div className="w-24 h-14 rounded-xl bg-zinc-900 border border-dashed border-zinc-700 flex items-center justify-center text-zinc-500 text-[10px]">
                  Sign on paper
                </div>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 rounded-lg cursor-pointer hover:bg-emerald-500/30 transition-colors">
                  Upload Sign
                  <input
                    type="file"
                    accept="image/*"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('signature_doc', e.target.files[0])}
                  />
                </label>
              )}
            </div>

            {/* 3. Aadhaar Card */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">Aadhaar Card File</span>
              {formData.aadhaar_card_doc || formData.aadhaar_card_url ? (
                <div className="flex flex-col items-center gap-1">
                  <div className="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                    <CheckCircle2 className="w-4 h-4" />
                    <span>Attached</span>
                  </div>
                  {(formData.aadhaar_card_url || formData.aadhaar_card_doc || '').startsWith('http') && (
                    <a
                      href={formData.aadhaar_card_url || formData.aadhaar_card_doc}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-[9px] text-sky-400 underline flex items-center gap-1"
                    >
                      <Eye className="w-3 h-3" /> View Current Aadhaar
                    </a>
                  )}
                </div>
              ) : (
                <span className="text-[10px] text-zinc-500">Not uploaded</span>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/40 rounded-lg cursor-pointer hover:bg-sky-500/30 transition-colors">
                  Attach Aadhaar
                  <input
                    type="file"
                    accept="image/*,application/pdf"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('aadhaar_card_doc', e.target.files[0])}
                  />
                </label>
              )}
            </div>

            {/* 4. PAN Card */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">PAN Card File</span>
              {formData.pan_card_doc || formData.pan_card_url ? (
                <div className="flex flex-col items-center gap-1">
                  <div className="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                    <CheckCircle2 className="w-4 h-4" />
                    <span>Attached</span>
                  </div>
                  {(formData.pan_card_url || formData.pan_card_doc || '').startsWith('http') && (
                    <a
                      href={formData.pan_card_url || formData.pan_card_doc}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-[9px] text-sky-400 underline flex items-center gap-1"
                    >
                      <Eye className="w-3 h-3" /> View Current PAN
                    </a>
                  )}
                </div>
              ) : (
                <span className="text-[10px] text-zinc-500">Not uploaded</span>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/40 rounded-lg cursor-pointer hover:bg-sky-500/30 transition-colors">
                  Attach PAN
                  <input
                    type="file"
                    accept="image/*,application/pdf"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('pan_card_doc', e.target.files[0])}
                  />
                </label>
              )}
            </div>

            {/* 5. Driving License */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">Driving License</span>
              {formData.driving_license_doc || formData.driving_license_url ? (
                <div className="flex flex-col items-center gap-1">
                  <div className="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                    <CheckCircle2 className="w-4 h-4" />
                    <span>Attached</span>
                  </div>
                  {(formData.driving_license_url || formData.driving_license_doc || '').startsWith('http') && (
                    <a
                      href={formData.driving_license_url || formData.driving_license_doc}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-[9px] text-sky-400 underline flex items-center gap-1"
                    >
                      <Eye className="w-3 h-3" /> View Current Driving License
                    </a>
                  )}
                </div>
              ) : (
                <span className="text-[10px] text-zinc-500">Not uploaded</span>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/40 rounded-lg cursor-pointer hover:bg-sky-500/30 transition-colors">
                  Attach Driving License
                  <input
                    type="file"
                    accept="image/*,application/pdf"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('driving_license_doc', e.target.files[0])}
                  />
                </label>
              )}
            </div>

            {/* 6. Cancelled Cheque / Bank Passbook */}
            <div className="p-3 bg-zinc-950/80 rounded-xl border border-zinc-800 flex flex-col items-center justify-center text-center space-y-2">
              <span className="text-[10px] font-bold text-zinc-300">Cancelled Cheque / Passbook</span>
              {formData.bank_passbook_doc || formData.bank_passbook_url ? (
                <div className="flex flex-col items-center gap-1">
                  <div className="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                    <CheckCircle2 className="w-4 h-4" />
                    <span>Attached</span>
                  </div>
                  {(formData.bank_passbook_url || formData.bank_passbook_doc || '').startsWith('http') && (
                    <a
                      href={formData.bank_passbook_url || formData.bank_passbook_doc}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-[9px] text-sky-400 underline flex items-center gap-1"
                    >
                      <Eye className="w-3 h-3" /> View Bank Document
                    </a>
                  )}
                </div>
              ) : (
                <span className="text-[10px] text-zinc-500">Not uploaded</span>
              )}
              {!isFormLocked && (
                <label className="text-[9px] px-2.5 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/40 rounded-lg cursor-pointer hover:bg-sky-500/30 transition-colors">
                  Attach Bank Doc
                  <input
                    type="file"
                    accept="image/*,application/pdf"
                    className="hidden"
                    onChange={(e) => e.target.files?.[0] && handleFileUpload('bank_passbook_doc', e.target.files[0])}
                  />
                </label>
              )}
            </div>
          </div>

          {/* Legal Declaration */}
          <div className="p-3 bg-zinc-950/90 rounded-xl border border-zinc-800 space-y-2.5">
            <label className="flex items-start space-x-2.5 cursor-pointer">
              <input
                type="checkbox"
                disabled={isFormLocked}
                checked={declared}
                onChange={(e) => setDeclared(e.target.checked)}
                className="mt-0.5 rounded border-zinc-700 text-amber-500 focus:ring-amber-500/20 bg-zinc-900"
              />
              <span className="text-[10px] text-zinc-300 leading-relaxed select-none">
                <strong>Declaration:</strong> I hereby declare that the above particulars are true to the extent of my knowledge and I understand that any misrepresentation or omission of facts can call for cause of disqualification.
              </span>
            </label>

            <div className="grid grid-cols-2 gap-2 pt-2 border-t border-zinc-800/80">
              <div>
                <label className="text-[10px] text-zinc-400 font-semibold">Declaration Place (Office)</label>
                {(() => {
                  const currentPlace = (formData.declaration_place || '').trim();
                  const options = [...officePlaces];
                  if (currentPlace && !options.some((p) => p.toLowerCase() === currentPlace.toLowerCase())) {
                    options.push(currentPlace);
                  }
                  return (
                    <select
                      disabled={isFormLocked}
                      value={currentPlace}
                      onChange={(e) => setFormData({ ...formData, declaration_place: e.target.value })}
                      className="w-full mt-1 bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1.5 text-xs text-white focus:border-amber-400 focus:outline-none"
                    >
                      <option value="">-- Select Office Location --</option>
                      {options.map((opt) => (
                        <option key={opt} value={opt}>
                          {opt}
                        </option>
                      ))}
                    </select>
                  );
                })()}
              </div>
              <div>
                <label className="text-[10px] text-zinc-400 font-semibold">Date</label>
                <input
                  type="date"
                  disabled={isFormLocked}
                  value={formData.declaration_date || ''}
                  onChange={(e) => setFormData({ ...formData, declaration_date: e.target.value })}
                  className="w-full mt-1 bg-zinc-900 border border-zinc-800 rounded-lg px-2 py-1 text-xs text-white focus:outline-none"
                />
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Bottom Sticky Action Bar */}
      <div className="bg-zinc-950 p-3 rounded-2xl border border-zinc-800 shadow-xl flex items-center justify-between space-x-2">
        <button
          type="button"
          onClick={onBack}
          className="px-3 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-zinc-300 text-xs font-semibold flex items-center space-x-1.5 transition-colors cursor-pointer"
        >
          <ArrowLeft className="w-4 h-4" />
          <span>Back</span>
        </button>

        {!isFormLocked ? (
          <div className="flex items-center space-x-2">
            <button
              type="button"
              disabled={isSaving}
              onClick={() => handleSubmit('draft')}
              className="px-3.5 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs font-bold flex items-center space-x-1.5 transition-colors cursor-pointer"
            >
              <Save className="w-3.5 h-3.5 text-zinc-400" />
              <span>{isSaving ? 'Saving...' : 'Save Draft'}</span>
            </button>

            <button
              type="button"
              disabled={isSaving}
              onClick={() => handleSubmit('submit')}
              className="px-4 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 active:from-amber-600 active:to-amber-500 text-zinc-950 text-xs font-bold flex items-center space-x-1.5 transition-colors shadow-md shadow-amber-950/30 cursor-pointer"
            >
              <Send className="w-3.5 h-3.5" />
              <span>{isSaving ? 'Submitting...' : 'Submit to HR'}</span>
            </button>
          </div>
        ) : (
          <div className="text-[11px] text-emerald-400 font-bold flex items-center space-x-1.5">
            <Lock className="w-4 h-4" />
            <span>Form is Locked & Approved</span>
          </div>
        )}
      </div>
    </div>
  );
};
