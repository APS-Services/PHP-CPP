/**
 *  Test extension for unset() of a property: a class with __unset(), which records the name, and a callback
 *  property (a getter, no field) that cannot be unset; one class without __unset() and properties at all.
 */
#include <phpcpp.h>

class Magic : public Php::Base
{
    mutable std::string _last;

public:
    void __unset(const Php::Value &key) const { _last = key.stringValue(); }

    Php::Value last() const { return _last; }
};

class Plain : public Php::Base
{
};

extern "C" {
    PHPCPP_EXPORT void *get_module()
    {
        static Php::Extension extension("unset_property", "1.0");

        Php::Class<Magic> magic("Magic");
        magic.property("last", &Magic::last);
        extension.add(std::move(magic));

        Php::Class<Plain> plain("Plain");
        extension.add(std::move(plain));

        return extension;
    }
}
