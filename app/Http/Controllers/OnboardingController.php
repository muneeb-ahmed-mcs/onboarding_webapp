<?php

namespace App\Http\Controllers;

use App\Models\OnboardingSession;
use App\Models\Tenant;
use App\Jobs\ProvisionTenantJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class OnboardingController extends Controller
{
    // show step by token (or new)
    public function start()
    {
        // create a blank session and redirect to step 1
        $session = OnboardingSession::createNew();
        return redirect()->route('onboarding.step', ['token' => $session->token, 'step' => 1]);
    }

    public function showStep($token, $step)
    {
        $session = OnboardingSession::where('token', $token)->firstOrFail();

        if ($session->isExpired()) {
            abort(410, 'Onboarding session expired.');
        }

        // render blade for step
        return view("onboarding.step{$step}", compact('session','step'));
    }

    public function postStep(Request $request, $token, $step)
    {
        $session = OnboardingSession::where('token', $token)->firstOrFail();

        if ($session->isExpired()) {
            return redirect()->route('onboarding.start')->with('error','Session expired. Start again.');
        }

        switch ($step) {
            case 1:
                return $this->handleStep1($request, $session);
            case 2:
                return $this->handleStep2($request, $session);
            case 3:
                return $this->handleStep3($request, $session);
            case 4:
                return $this->handleStep4($request, $session);
            case 5:
                return $this->handleStep5($request, $session);
            default:
                abort(404);
        }
    }

    protected function handleStep1(Request $request, OnboardingSession $session)
    {
        $v = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255'
        ]);
        $v->after(function($validator) use ($request) {
            // check uniqueness across onboarding_sessions
            $email = $request->email;
            if (OnboardingSession::where('email',$email)->where('status','!=','failed')->exists()) {
                $validator->errors()->add('email','An onboarding session already uses this email.');
            }
            // check in tenants table (if tenant stores admin email in meta)
            if (Tenant::where('meta->admin_email',$email)->exists()) {
                $validator->errors()->add('email','Email already used by an existing tenant.');
            }
        });
        $v->validate();

        $session->update([
            'full_name' => $request->full_name,
            'email' => $request->email,
            'status' => 'incomplete'
        ]);

        return redirect()->route('onboarding.step', ['token'=>$session->token,'step'=>2]);
    }

    protected function handleStep2(Request $request, OnboardingSession $session)
    {
        $v = Validator::make($request->all(), [
            'password' => [
                'required','string','min:8',
                'regex:/[a-z]/','regex:/[A-Z]/','regex:/[0-9]/','regex:/[^A-Za-z0-9]/'
            ],
            'password_confirmation' => 'required|same:password',
        ]);
        $v->validate();

        $session->update([
            'password_hash' => Hash::make($request->password),
        ]);

        return redirect()->route('onboarding.step', ['token'=>$session->token,'step'=>3]);
    }

    protected function handleStep3(Request $request, OnboardingSession $session)
    {
        $v = Validator::make($request->all(), [
            'company_name' => 'required|string|max:255',
            'subdomain' => ['required','string','max:63','regex:/^[a-z0-9-]+$/'],
        ]);
        $v->after(function($validator) use ($request) {
            $sub = Str::lower(trim($request->subdomain));
            $reserved = config('multitenancy.reserved_subdomains', []);
            if (in_array($sub, $reserved)) {
                $validator->errors()->add('subdomain','This subdomain is reserved.');
                return;
            }
            if (Tenant::where('subdomain', $sub)->exists()) {
                $validator->errors()->add('subdomain','Subdomain already taken.');
            }
            if (OnboardingSession::where('subdomain',$sub)->where('id','!=',request()->session_token ?? null)->exists()) {
                $validator->errors()->add('subdomain','Subdomain reserved by another onboarding session.');
            }
        });
        $v->validate();

        $session->update([
            'company_name' => $request->company_name,
            'subdomain' => Str::lower(trim($request->subdomain)),
            'company_meta' => $request->only('industry','company_size') // optional
        ]);

        return redirect()->route('onboarding.step', ['token'=>$session->token,'step'=>4]);
    }

    protected function handleStep4(Request $request, OnboardingSession $session)
    {
        $v = Validator::make($request->all(), [
            'billing_name' => 'required|string|max:255',
            'billing_address' => 'required|string',
            'billing_country' => 'required|string',
            'billing_phone' => 'required|string',
        ]);
        $v->after(function($validator) use ($request) {
            // phone basic E.164-ish check
            if (!preg_match('/^\+?[0-9\-\s]{6,20}$/', $request->billing_phone)) {
                $validator->errors()->add('billing_phone','Invalid phone format.');
            }
        });
        $v->validate();

        $session->update($request->only('billing_name','billing_address','billing_country','billing_phone'));

        return redirect()->route('onboarding.step', ['token'=>$session->token,'step'=>5]);
    }

    protected function handleStep5(Request $request, OnboardingSession $session)
    {
        // final validation
        $required = ['full_name','email','password_hash','company_name','subdomain','billing_name','billing_address','billing_country','billing_phone'];
        foreach ($required as $f) {
            if (!$session->{$f}) {
                return redirect()->route('onboarding.step', ['token'=>$session->token,'step'=>1])
                    ->with('error','Missing required data. Please complete all steps.');
            }
        }

        // mark submitted and dispatch provisioning job
        $session->update(['status' => 'submitted']);

        // dispatch job to queue
        ProvisionTenantJob::dispatch($session->id);

        // update status
        $session->update(['status' => 'provisioning']);

        // render a waiting/confirmation page
        return view('onboarding.provisioning', ['session' => $session]);
    }
}
