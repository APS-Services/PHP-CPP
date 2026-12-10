/**
 *  Test extension for calls of methods a class does not have: one class without __call(), __callStatic() and
 *  __invoke(), one with all three, whose __call() leaves names it does not know to Base's, and one with only __call().
 */
#include <phpcpp.h>

class Plain : public Php::Base
{
public:
    static Php::Value make() { return Php::Object("Plain", new Plain()); }
};

class Magic : public Php::Base
{
public:
    Php::Value __call(const char *method, Php::Parameters &params) const
    {
        if (std::string(method) == "known") return "call";
        return Php::Base::__call(method, params);
    }

    static Php::Value __callStatic(const char *method, Php::Parameters &params)
    {
        return std::string("callStatic ") + method;
    }

    Php::Value __invoke(Php::Parameters &params) const { return "invoke"; }
};

class CallOnly : public Php::Base
{
public:
    Php::Value __call(const char *method, Php::Parameters &params) const
    {
        return std::string("call ") + method;
    }
};

class Overloaded : public Php::Base
{
public:
    Php::Value __call(const char *method, Php::Parameters &params) { return std::string("call ") + method; }
    Php::Value __call(const char *method, Php::Parameters &params) const { return std::string("const call ") + method; }
};

extern "C" {
    PHPCPP_EXPORT void *get_module()
    {
        static Php::Extension extension("undefined_method", "1.0");

        Php::Class<Plain> plain("Plain");
        plain.method<&Plain::make>("make");
        extension.add(std::move(plain));

        Php::Class<Magic> magic("Magic");
        extension.add(std::move(magic));

        Php::Class<CallOnly> callOnly("CallOnly");
        extension.add(std::move(callOnly));

        Php::Class<Overloaded> overloaded("Overloaded");
        extension.add(std::move(overloaded));

        return extension;
    }
}
